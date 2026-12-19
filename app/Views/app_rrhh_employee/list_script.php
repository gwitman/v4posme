<script>
	$(document).ready(function(){	
		$(document).on("click","#btnView",function(){
			window.open("<?php echo base_url(); ?>/core_view/chooseview/"+componentID,"MsgWindow","width=900,height=450");
			window.fn_aceptCallback = fn_aceptCallback; 
		});		
		$(document).on("click","#btnEdit",function(){
		
			if(objRowTableListView != undefined){
				fnWaitOpen();
				var data 		= objTableListView.fnGetData(objRowTableListView);			
				window.location	= "<?php echo base_url(); ?>/app_rrhh_employee/edit/companyID/"+data[0]+"/branchID/"+data[1]+"/entityID/"+data[2];
			}
			else{
				fnShowNotification("Seleccionar el Registro...","error");
			}
			
		}); 
		$(document).on("click","#btnEliminar",function(){		
			if(objRowTableListView != undefined){
				var data 		= objTableListView.fnGetData(objRowTableListView);				
				fnShowConfirm("Confirmar..","Desea eliminar este Registro...",function(){
					fnWaitOpen();
					$.ajax({									
						cache       : false,
						dataType    : 'json',
						type        : 'POST',
						url  		: "<?php echo base_url(); ?>/app_rrhh_employee/delete",
						data 		: {companyID : data[0], branchID :data[1],entityID: data[2] },
						success:function(data){
							console.info("complete delete success");
							fnWaitClose();
							if(data.error){
								fnShowNotification(data.message,"error");
							}
							else{				
								fnShowNotification("success","success");
								objTableListView.fnDeleteRow(objRowTableListView);
							}
						},
						error:function(xhr,data){	
							console.info("complete delete error");									
							fnWaitClose();
							fnShowNotification("Error 505","error");
						}
					});
				});
			}
			else{
				fnShowNotification("Seleccionar el Registro...","error");
			}
		});
		$(document).on("click","#btnNuevo",function(){
			fnWaitOpen();
			window.location	= "<?php echo base_url(); ?>/app_rrhh_employee/add";
		});

		//La grilla se inicializa en su propio ready: se decora despues
		setTimeout(empListDecorar, 0);
	});

	//Paleta de la lista: el mismo texto (nombre o departamento) siempre toma el mismo color
	var EMP_LIST_COLORES = ["#3949ab","#7b1fa2","#c2185b","#e53935","#f4511e","#fb8c00","#43a047","#00897b","#0288d1","#5e35b1","#6d4c41","#546e7a"];

	//Indice de color estable a partir de un texto
	function empListColor(texto){
		var hash = 0;
		for(var i = 0; i < texto.length; i++){
			hash = ((hash << 5) - hash + texto.charCodeAt(i)) | 0;
		}
		return EMP_LIST_COLORES[Math.abs(hash) % EMP_LIST_COLORES.length];
	}

	//Iniciales del nombre: primera letra de las dos primeras palabras
	function empListIniciales(nombre){
		var partes = $.trim(nombre).split(/\s+/);
		var letras = (partes[0] || "").charAt(0) + (partes.length > 1 ? partes[1].charAt(0) : "");
		return letras.toUpperCase() || "?";
	}

	//Decora la grilla (solo visual, no cambia los datos de DataTables): avatar en Nombre, color por
	//Departamento, insignias en Codigo e Ingreso, y llena el resumen. Las columnas se ubican por su titulo,
	//asi funciona con cualquier vista; si una columna no existe, solo se omite su decoracion
	function empListDecorar(){
		if(typeof objTableListView === "undefined" || !objTableListView) return;

		//Posicion de cada columna visible segun su titulo
		var columnas = {};
		$("#ListView thead th").each(function(i){
			//Sin tildes: "Código" y "Codigo" son la misma columna
			columnas[$.trim($(this).text()).toUpperCase().normalize("NFD").replace(/[\u0300-\u036f]/g,"")] = i;
		});
		var colNombre  = columnas["NOMBRE"];
		var colDepto   = columnas["DEPARTAMENTO"];
		var colCodigo  = columnas["CODIGO"];
		var colIngreso = columnas["INGRESO"];

		var anioActual = String(new Date().getFullYear());
		var total      = 0;
		var nuevos     = 0;
		var deptos     = {};

		$(objTableListView.fnGetNodes()).each(function(){
			var $fila = $(this);
			if($fila.hasClass("pm-grid-total")) return;
			var $celdas = $fila.children("td");
			total++;

			//Departamento: pastilla de color y franja de la fila
			if(colDepto !== undefined){
				var $depto = $celdas.eq(colDepto);
				var depto  = $.trim($depto.text());
				if(depto !== ""){
					deptos[depto.toUpperCase()] = true;
					if(!$fila.data("empDecorada")){
						var colorDepto = empListColor(depto.toUpperCase());
						$fila.css("--emp-row-color", colorDepto);
						$depto.empty().append(
							$("<span class='emp-pill'></span>").text(depto).css({ color : colorDepto, background : colorDepto + "1a", borderColor : colorDepto + "55" })
						);
					}
				}
			}

			//Ingreso: cuenta los que entraron este año
			if(colIngreso !== undefined){
				var $ingreso = $celdas.eq(colIngreso);
				var ingreso  = $.trim($ingreso.text());
				var anio     = (ingreso.match(/\d{4}/) || [""])[0];
				if(anio === anioActual) nuevos++;
				if(ingreso !== "" && !$fila.data("empDecorada"))
					$ingreso.empty().append($("<span class='emp-fecha'></span>").text(ingreso));
			}

			if($fila.data("empDecorada")) return;

			//Nombre: avatar con iniciales
			if(colNombre !== undefined){
				var $nombre = $celdas.eq(colNombre);
				var nombre  = $.trim($nombre.text());
				if(nombre !== ""){
					$nombre.empty().append(
						$("<span class='emp-avatar'></span>").text(empListIniciales(nombre)).css("background", empListColor(nombre.toUpperCase())),
						$("<span class='emp-nombre'></span>").text(nombre)
					);
				}
			}

			//Codigo: insignia
			if(colCodigo !== undefined){
				var $codigo = $celdas.eq(colCodigo);
				var codigo  = $.trim($codigo.text());
				if(codigo !== "") $codigo.empty().append($("<span class='emp-codigo'></span>").text(codigo));
			}

			$fila.data("empDecorada", true);
		});

		//Resumen
		$("#empStatTotal").text(total);
		$("#empStatDepto").text(colDepto !== undefined ? Object.keys(deptos).length : "-");
		$("#empStatNuevo").text(colIngreso !== undefined ? nuevos : "-");
	}
	
	function fn_aceptCallback(data){
			var dataViewID 	= data[0];
			window.location = "../../app_rrhh_employee/index/"+dataViewID;   
	}					
</script>