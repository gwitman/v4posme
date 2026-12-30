/**
 * posme - Grillas (core_web_view::renderGreed, renderGreedMobile, renderGreedWithHtmlInFild,
 *         renderGreedWithHtmlInFildMobile): capa visual moderna y responsive.
 * Feature: rediseno-grid
 *
 * Solo agrega atributos/clases; no toca datos, columnas, ids ni los eventos de la grilla
 * (objTable<id>, objRowTable<id>, fnGetData, fnUpdate, clic y doble clic siguen igual).
 *
 *   1. .pm-grid-wrapper en el .dataTables_wrapper de cada table.pm-grid (estilo de filtro,
 *      cantidad de elementos y paginacion).
 *   2. data-label en cada <td> con el texto del encabezado visible: en telefono (<= 767px)
 *      cada fila se muestra como tarjeta "ETIQUETA  valor" (posme-grid.css).
 *   3. Clic en .btnInfo: abre ModalMasInformacion con el .moreInfo de la celda.
 *   4. Filtros por columna y boton Excel (core_web_view::renderFilterBar).
 *
 * Se incluye junto a cada grilla (tambien en HTML traido por AJAX): se inicializa una sola vez
 * y las grillas nuevas se preparan con el evento "draw" de DataTables 1.9 (burbujea al document).
 */
(function (window, document, $) {
	'use strict';

	if (!$) {
		return;
	}
	//Ya cargado: solo preparar las grillas nuevas
	if (window.pmGrid) {
		$(function () {
			window.setTimeout(window.pmGrid.refrescar, 0);
		});
		return;
	}

	function etiquetar(tabla) {
		var $tabla = $(tabla);
		var titulos = [];
		$tabla.children('thead').children('tr').first().children('th').each(function () {
			titulos.push($.trim($(this).text()));
		});
		if (titulos.length === 0) {
			return;
		}
		$tabla.children('tbody').children('tr').each(function () {
			$(this).children('td').each(function (i) {
				//Fila "sin datos": dataTables_empty (DataTables 1.9) o dt-empty (DataTables 2)
				var clases = ' ' + this.className + ' ';
				if (clases.indexOf(' dataTables_empty ') >= 0 || clases.indexOf(' dt-empty ') >= 0) {
					return;
				}
				var titulo = titulos[i] || '';
				if (this.getAttribute('data-label') !== titulo) {
					this.setAttribute('data-label', titulo);
				}
			});
		});
	}

	function preparar(tabla) {
		//Contenedor: .dataTables_wrapper (DataTables 1.9) o .dt-container (DataTables 2, renderGreedJson)
		var $envoltura = $(tabla).closest('.dataTables_wrapper, .dt-container');
		if ($envoltura.length > 0 && !$envoltura.hasClass('pm-grid-wrapper')) {
			$envoltura.addClass('pm-grid-wrapper');
		}
		etiquetar(tabla);
	}

	function refrescar() {
		$('table.pm-grid').each(function () {
			preparar(this);
		});
	}

	window.pmGrid = { refrescar: refrescar, etiquetar: etiquetar };

	//DataTables 1.9 dispara "draw" al iniciar, paginar, filtrar, ordenar y ocultar columnas
	$(document).on('draw', 'table.pm-grid', function (e) {
		if (e.target === this) {
			preparar(this);
		}
	});

	//Icono .btnInfo de las vistas (tb_company_dataview): muestra el .moreInfo de su celda en el modal.
	//Un solo evento para toda la grilla; no incluir <script> por fila en el sqlScript.
	$(document).on('click', 'table.pm-grid .btnInfo', function () {
		if (typeof window.mostrarModal !== 'function' || !document.getElementById('ModalMasInformacion')) {
			return;
		}
		$('#txtInformationAdicional').html($(this).parent().find('.moreInfo').first().html());
		window.mostrarModal('ModalMasInformacion');
	});

	//Modal de filtros (core_web_view::renderFilterBar): directo en el body para que ningun contenedor
	//la recorte; al abrir muestra los filtros aplicados y descarta lo digitado sin filtrar
	$(function () {
		$('.pm-grid-filter-modal').appendTo('body').on('show.bs.modal', function (e) {
			if (e.target === this) {
				$(this).find('form')[0].reset();
			}
		});
	});

	/* ---------- Exportar a Excel (SheetJS, se descarga solo al exportar) ---------- */
	var URL_SHEETJS = 'https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js';

	function cargarSheetJs() {
		if (window.XLSX) {
			return $.Deferred().resolve().promise();
		}
		return $.ajax({ url: URL_SHEETJS, dataType: 'script', cache: true, timeout: 30000 });
	}

	//Importes y cantidades como numero; codigos con ceros a la izquierda y numeros largos quedan como texto
	function valorExcel(texto) {
		var esNumero = /^-?(0|[1-9]\d{0,14}|[1-9]\d{0,2}(,\d{3})+)(\.\d+)?$/.test(texto);
		return esNumero ? Number(texto.replace(/,/g, '')) : texto;
	}

	/**
	 * Columnas visibles y filas de la grilla, con su orden actual: todas las paginas, y solo lo que
	 * coincide con el cuadro "Filtro" si tiene texto.
	 * @param {string} idTabla id de la grilla (DataTables 1.9, objTable<id>).
	 * @return {Array<Array>} la primera fila son los encabezados.
	 */
	function datosExcel(idTabla) {
		var texto = function () {
			var $celda = $(this).clone();
			$celda.find('script, style, .moreInfo').remove();
			return $.trim($celda.text().replace(/\s+/g, ' '));
		};
		//Las columnas ocultas no estan en el DOM (fnSetColumnVis)
		var filas = [$('#' + idTabla).children('thead').children('tr').first().children('th').map(texto).get()];
		window['objTable' + idTabla].$('tr', { filter: 'applied', order: 'current' }).each(function () {
			filas.push($.map($(this).children('td').map(texto).get(), valorExcel));
		});
		return filas;
	}

	window.pmGrid.datosExcel = datosExcel;

	$(document).on('click', '.pm-grid-excel', function () {
		var $boton = $(this);
		var filas = datosExcel($boton.data('table'));
		if (filas.length < 2) {
			window.fnShowNotification('No hay registros para exportar', 'error');
			return;
		}
		$boton.prop('disabled', true);
		cargarSheetJs().done(function () {
			var XLSX = window.XLSX;
			var hoja = XLSX.utils.aoa_to_sheet(filas);
			hoja['!cols'] = $.map(filas[0], function (titulo, i) {
				var ancho = 0;
				$.each(filas, function () {
					ancho = Math.max(ancho, String(this[i]).length);
				});
				return { wch: Math.min(60, ancho + 3) };
			});
			hoja['!autofilter'] = { ref: hoja['!ref'] };
			var libro = XLSX.utils.book_new();
			XLSX.utils.book_append_sheet(libro, hoja, 'Lista');
			var hoy = new Date();
			var fecha = [hoy.getFullYear(), ('0' + (hoy.getMonth() + 1)).slice(-2), ('0' + hoy.getDate()).slice(-2)].join('-');
			XLSX.writeFile(libro, String($boton.data('file')).replace(/[^\wáéíóúñÁÉÍÓÚÑ-]+/g, '_') + '_' + fecha + '.xlsx');
		}).fail(function () {
			window.fnShowNotification('No se pudo generar el Excel. Revise su conexión a internet.', 'error');
		}).always(function () {
			$boton.prop('disabled', false);
		});
	});

	//Respaldo: las grillas se crean en su propio $(document).ready, despues de este archivo
	$(function () {
		window.setTimeout(refrescar, 0);
	});
	$(window).on('load', refrescar);

})(window, document, window.jQuery);
