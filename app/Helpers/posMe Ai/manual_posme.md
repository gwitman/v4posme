# Manual de uso de posMe (borrador para el asistente Jordania)

Este manual lo consulta Jordania con la herramienta buscar_en_manual. Cada sección empieza con `## Título`.
Las rutas de menú son las del menú estándar; el menú real de cada usuario depende de sus permisos
(Jordania usa la herramienta ruta_menu para confirmarlo). Lo marcado con REVISAR debe completarlo el equipo de posMe.
Este archivo es la fuente principal del manual de usuario: lo mantiene el agente posme-documentacion, que copia cada cambio
a public/resource/file_manual/manual_usuario_posme.txt. No use encabezados # ni ### en el cuerpo.

## Cómo funcionan las pantallas de posMe (listas y registros)
Ruta: cualquier opción del menú.
1. Al entrar a una opción se muestra la lista de registros (búsqueda en la parte superior).
2. Para crear un registro use el botón **Nuevo** de la lista.
3. Para ver o modificar un registro haga clic sobre él en la lista; según la pantalla se abre la edición directamente o debe presionar **Editar**.
4. En la pantalla de edición use **Guardar** para guardar los cambios y **Atras** para volver a la lista.
5. Los documentos (facturas, abonos, ajustes, entradas, salidas) tienen un campo **Estado**: mientras están en REGISTRADO se pueden modificar; al pasar a APLICADO afectan inventario, caja o saldos.
Notas: en las pantallas con encabezado de acciones y tarjetas, en el teléfono el botón **Guardar** está en la barra inferior y los botones **Buscar** abren la búsqueda en una ventana dentro de la misma pantalla. **Limpiar** borra lo elegido.
Ver también: Elegir una opción en una lista desplegable (combo) y buscar en listas grandes.

## Elegir una opción en una lista desplegable (combo) y buscar en listas grandes
Ruta: cualquier pantalla o reporte con listas desplegables (combos).
1. Toque o haga clic en el combo: se abre la lista propia de su dispositivo (en el teléfono, la lista del sistema del teléfono). Todos los combos se ven con el mismo estilo en todas las pantallas; la opción vacía dice "seleccionar...".
2. En la computadora, con el combo seleccionado, escriba la primera letra para saltar a las opciones que empiezan con ella. Ya no hay un cuadro para escribir dentro del combo.
3. En las listas grandes aparece encima del combo un cuadro **Buscar...**: escriba parte del nombre y la lista se reduce a lo que coincide (no importan acentos ni mayúsculas). Si nada coincide se ve "Sin coincidencias". Luego elija la opción en el combo.
Listas con cuadro **Buscar...**:
- Cuenta contable en la configuración de documentos (TRANSA > DOCUMENTOS) y en el reporte Auxiliar de cuenta.
- Cliente en los reportes de CxC de movimientos (estado de cuenta) y de pagos.
- Proveedor en los reportes de compras, en el de comisión de proveedor (Cobranza) y en el reporte de lista de productos (Inventario).
- **Vendedor** en la factura (FACTURACION > FACTURAR).
- Ciudad en las pantallas de cliente, proveedor, colaborador y producto.
<!-- REVISAR: nombres exactos en el menu de los reportes de pagos (app_cxc_report/pay), compras (app_cxp_report/detail_purchase, app_inventory_report/purchase, app_purchase_report/purchase_detail) y lista de productos (app_inventory_report/list_item) -->
Ver también: Cómo funcionan las pantallas de posMe (listas y registros).

## Adjuntar, subir o ver archivos de un documento (botón Archivos)
Ruta: dentro de un documento (factura, abono, caja, gasto, compra, cheque, activo fijo, comprobante, etc.) > **Archivos**.
1. Abra el documento ya guardado y presione **Archivos** (en algunas pantallas es una pestaña u opción del menú de acciones).
2. Se abre en una pestaña nueva la ventana **Documentos**. Cada documento tiene su propia carpeta: lo que suba queda solo en ese documento.
3. Para subir archivos arrástrelos desde su computadora a la ventana o use el botón **Subir** de la barra. Los archivos grandes se suben por partes y se ve una barra de progreso.
4. Para abrir un archivo haga doble clic sobre él: se abre en una pestaña nueva.
5. Para verlo sin abrirlo selecciónelo y presione la barra espaciadora o el botón de **Vista rápida** (imágenes, PDF y texto).
6. Para descargarlo selecciónelo y use **Descargar**.
Botones de la barra: atrás y adelante, recargar, inicio y subir un nivel, nueva carpeta, subir, abrir, descargar, vista rápida, información, copiar, cortar y pegar, eliminar, duplicar, renombrar, redimensionar o rotar imagen, buscar, vista de lista o de iconos, ordenar, pantalla completa y ayuda. También puede hacer clic derecho sobre un archivo o en el espacio vacío para ver el menú con estas opciones.
Notas: ya no aparece abajo un cuadro de subida aparte; todo se hace en la misma ventana.
Ver también: Archivos permitidos y avisos en la ventana Documentos.

## Archivos permitidos y avisos en la ventana Documentos
Ruta: dentro de un documento > **Archivos** (ventana **Documentos**).
Tipos de archivo permitidos: imágenes (jpg, png, gif, webp, bmp), PDF, txt, csv, xml, Word, Excel, PowerPoint, documentos OpenDocument y zip.
Restricciones:
- Cada archivo puede pesar como máximo 20 MB.
- No se permiten archivos cuyo nombre empiece con punto ni archivos ejecutables o de script (php, exe, bat, html, svg, js y similares). Tampoco se puede renombrar un archivo para darle una de esas extensiones.
- No están disponibles comprimir o descomprimir, editar el archivo en línea, crear un archivo vacío ni ocultar archivos.
- El archivo plantilla_de_tasa_de_cambio.csv (de MONEDAS) es de solo lectura y no se puede borrar.
Si aparece el aviso "Solicitud inválida, recargue", presione F5 para recargar la ventana **Documentos** y repita la acción.
Ver también: Adjuntar, subir o ver archivos de un documento (botón Archivos).

## Facturar (crear una factura de venta)
Ruta: Menú > FACTURACION > FACTURAR (o FACTURACION > NUEVA FACTURA).
1. Entre a FACTURACION > FACTURAR y presione **Nuevo** (o use NUEVA FACTURA para ir directo).
2. Seleccione el cliente (o deje el cliente de contado / predeterminado).
3. Elija el tipo de pago: CONTADO o CREDITO. Si es a crédito, complete la pestaña **Info de Credito.** (plazo, frecuencia de pago, interés).
4. Agregue los productos con **AGREGAR PRO** (o escaneando el código de barras) e indique cantidad y precio.
5. Según la configuración de su empresa, puede aplicar un descuento por producto o un descuento global (ver Aplicar un descuento en una factura).
6. Para quitar un producto use **ELIMINAR PRO**.
7. Presione **PROCESAR PAGO**, registre lo recibido (efectivo, tarjeta, transferencia, córdobas o dólares) y aplique la factura. En facturas de contado, el cliente también puede pagar con su saldo de notas de crédito en la fila **NOTAS CRÉD.**
8. Use **IMPRIMIR** para imprimir el ticket o factura.
Notas: algunas cajas exigen tener la caja abierta (**ABRIR CAJA**) antes de facturar. <!-- REVISAR: confirmar el orden exacto de PROCESAR PAGO / aplicar segun la configuracion -->
Ver también: Imprimir una factura (Preview, A4 o directo a la impresora); Aplicar un descuento en una factura (por producto o global); Pagar una factura con notas de crédito del cliente (NOTAS CRÉD.); Cobrar una factura en córdobas y dólares (cambio o vuelto); Factura de crédito: fecha del primer pago y días no cobrables.

## Cobrar una factura en córdobas y dólares (cambio o vuelto)
Ruta: Menú > FACTURACION > FACTURAR > **PROCESAR PAGO** (panel **Pago**).
1. Escriba lo que entrega el cliente en córdobas en **02) MON.** y lo que entrega en dólares en **03) MON. EXT.** (también puede usar tarjeta, banco o transferencia en cualquiera de las dos monedas).
2. posMe convierte todo a la moneda de la factura con la tasa del día y muestra en **01) CAMBIO** el vuelto (positivo) o lo que falta (negativo).
Ejemplo con tasa 36.6243: factura de US$100; el cliente entrega C$1,000 y US$50. C$1,000 son US$27.30, así que lo recibido es US$77.30 y faltan US$22.70.
Notas: funciona igual en facturas en córdobas (los dólares se multiplican por la tasa) y en facturas en dólares (los córdobas se dividen entre la tasa). En facturas de crédito, el saldo disponible de la línea de crédito se convierte a la moneda de la factura antes de validar si alcanza.
Ver también: Cómo funciona la tasa de cambio (córdobas por dólar).

## Factura de crédito: fecha del primer pago y días no cobrables
Ruta: Menú > FACTURACION > FACTURAR, pestaña **Info de Credito.**, campo **Primer Pago**.
1. Al facturar a crédito, elija en **Primer Pago** la fecha de la primera cuota.
2. La pantalla de facturación no valida que esa fecha sea un día cobrable: se acepta aunque caiga en un día excluido de la línea de crédito o en un feriado.
Notas: en las cuotas semanales, catorcenales, quincenales y de 45 días, si una fecha de pago cae en un día no cobrable se corre al siguiente día cobrable (antes se corría un solo día).
Ver también: Crear una línea de crédito.

## Aplicar un descuento en una factura (por producto o global)
Ruta: Menú > FACTURACION > FACTURAR (nueva factura o edición de una factura).
Solo está disponible si su empresa tiene activo el descuento por producto en factura (según la configuración de su empresa); si no, la pantalla funciona como siempre.
1. Descuento por producto: toque el botón de información del producto en el detalle de la factura. En la ventana **Información del producto**, sección **Descuento del producto**, escriba **Descuento %** o **Descuento monto** (el otro se calcula solo y se muestra el sub total con descuento) y presione **Aceptar**.
2. Si después cambia la cantidad o el precio del producto, se conserva el porcentaje y se recalcula el monto del descuento.
3. Descuento global: en el resumen de la factura escriba **% DESC** (porcentaje) o **DESC** (monto). Se calcula sobre el SUB TOTAL sin IVA y se reparte entre todos los productos.
4. Al aplicar el primer descuento de la factura se pide la clave de autorización (ver Autorizar un descuento en una factura con clave).
5. Continúe la factura y guárdela de la forma normal.
Restricciones:
- El descuento de un producto no puede ser mayor que precio × cantidad de esa línea ni mayor a 100%.
- En una misma factura se usa uno u otro: si algún producto tiene descuento, **% DESC** queda bloqueado y **DESC** solo ajusta el total de los descuentos por producto (ver Ajustar el total del descuento en el cobro cuando hay descuento por producto); si hay descuento global, los descuentos por producto quedan bloqueados. Al volver el descuento a 0 se desbloquean.
Notas: el detalle de la factura ya no muestra columnas de descuento; el descuento de cada producto se ve y se cambia en la ventana **Información del producto**, donde también se elige el precio, el vendedor, la serie y la referencia. Si la sección está bloqueada, un aviso indica el motivo (hay descuento global o no tiene permiso para modificar el detalle).
Ver también: Autorizar un descuento en una factura con clave; Cómo se calcula el IVA y el total de una factura con descuento.

## Ajustar el total del descuento en el cobro cuando hay descuento por producto
Ruta: Menú > FACTURACION > FACTURAR (nueva factura o edición de una factura), panel **Cobro**.
Disponible según la configuración de su empresa, cuando algún producto ya tiene descuento.
1. Aplique el descuento a uno o varios productos (ver Aplicar un descuento en una factura).
2. En el panel **Cobro**, en el campo **DESC** (monto), escriba el nuevo total de descuento que desea para la factura y salga del campo.
3. Si el descuento aún no se ha autorizado en esa factura, se pide la clave (ver Autorizar un descuento en una factura con clave). Si presiona **Cancelar**, se mantiene el descuento anterior.
4. La diferencia entre el nuevo total y el descuento actual se reparte sola entre los productos, en proporción al descuento que ya tenía cada uno. Cada producto actualiza su descuento en monto y en %; el precio unitario no cambia.
Ejemplo: dos productos con 100 de descuento cada uno (DESC = 200). Si escribe 205, cada producto queda con 102.50.
Notas:
- Sirve para aumentar o disminuir el descuento, por ejemplo para "cerrar" el precio en una negociación.
- Los productos sin descuento no reciben parte del ajuste, salvo que no quepa en los demás: ningún producto puede tener un descuento mayor que su precio × cantidad, y el total no puede ser mayor que el SUB TOTAL.
- **% DESC** sigue bloqueado mientras haya descuento por producto.
- Si no tiene permiso para modificar el detalle de la factura, **DESC** queda bloqueado.
- El descuento se calcula sobre el SUB TOTAL sin IVA: si los productos llevan IVA, el total a pagar baja un poco más que lo que aumentó el descuento.
Ver también: Autorizar un descuento en una factura con clave; Cómo se calcula el IVA y el total de una factura con descuento.

## Autorizar un descuento en una factura con clave
Ruta: Menú > FACTURACION > FACTURAR.
1. Al aplicar el primer descuento de la factura (por producto o global) aparece la ventana **Autorizar descuento**.
2. Escriba la clave de autorización y presione **Aceptar**. La clave se pide una sola vez por factura.
3. Si presiona **Cancelar**, el descuento que escribió se revierte.
4. Si intenta guardar la factura con un descuento que no fue autorizado, aparece la ventana **Autorizar descuento**; después de autorizar, presione de nuevo el botón para guardar.
Notas: al abrir una factura que ya tenía descuento y guardarla sin cambiar el descuento no se pide la clave. Si su empresa no tiene configurada una clave, no se pide. La clave la define el administrador o el equipo de soporte de posMe.
Ver también: Aplicar un descuento en una factura (por producto o global); Parámetros de la empresa: Descuento en factura.

## Cómo se calcula el IVA y el total de una factura con descuento
Ruta: Menú > FACTURACION > FACTURAR (resumen de la factura).
- SUB TOTAL: suma de los productos sin descuento.
- DESC: suma de todos los descuentos de la factura.
- IVA: se calcula sobre el precio ya con descuento, como indica la Ley de Concertación Tributaria (se recomienda confirmarlo con su contador).
- Cargo por servicio (**% SERV**): se calcula sobre el precio sin descuento.
- TOTAL = SUB TOTAL − DESC + IVA + servicio.
Ticket de 80 mm: en el formato de ticket con descuento (según la configuración de su empresa) se imprime "Desc: C$ x.xx" debajo de cada producto con descuento y, al final, SUB-TOTAL, DESC (solo si la factura tiene descuento), IVA y TOTAL ya con el descuento.
Ver también: Aplicar un descuento en una factura (por producto o global).

## Imprimir una factura (Preview, A4 o directo a la impresora)
Ruta: Menú > FACTURACION > FACTURAR (nueva factura o edición de una factura).
1. Con la factura guardada, presione **IMPRIMIR**.
2. Según la configuración de su empresa, se abre la ventana **Opciones de impresion**. Presione el formato que desea: **Preview** (documento), **Preview A4** o **Preview A4 Blanco**. Los botones visibles y sus nombres dependen de la configuración de su empresa. **Cerrar** cierra la ventana sin imprimir.
3. Normalmente se abre una pestaña nueva con la vista de impresión; imprima desde allí con el diálogo del navegador.
Impresión directa con QZ Tray: si su empresa tiene activada la impresión con QZ Tray, al presionar **Preview** la factura se envía directo a la impresora configurada para su empresa (o a la impresora predeterminada del equipo), sin abrir la vista ni el diálogo de impresión. Aparece el aviso "Documento enviado a la impresora: ..." con el nombre de la impresora.
Si no se puede imprimir con QZ Tray aparece el aviso "No se pudo imprimir con QZ Tray: (motivo). Se abrirá la vista de impresión." y se abre la vista de impresión de siempre, para imprimir de la forma normal.
Notas: **Preview A4** y **Preview A4 Blanco** siguen abriendo la vista de impresión. Si QZ Tray no está activado para su empresa, todo funciona como antes.
Ver también: Preparar un equipo para imprimir facturas con QZ Tray; Avisos al imprimir facturas con QZ Tray y qué hacer.

## Preparar un equipo para imprimir facturas con QZ Tray
Lo realiza el técnico o implementador de posMe, una vez en cada computadora que imprime facturas.
1. Instalar el programa QZ Tray (versión 2.2) y dejarlo abierto; se ve como un ícono en la bandeja, junto al reloj de Windows.
2. Copiar el certificado de la empresa en la carpeta de instalación de QZ Tray con el nombre override.crt y reiniciar QZ Tray.
3. Verificar que la impresora esté instalada en Windows con el nombre exacto configurado para la empresa, o que sea la impresora predeterminada del equipo.
4. En el navegador, permitir las ventanas emergentes del sitio de posMe. Si se bloquean, la vista de impresión de respaldo no se abre.
5. Hacer una factura de prueba y presionar **IMPRIMIR** > **Preview**. La primera vez QZ Tray puede pedir permiso: marque "Remember this decision" y presione **Allow**. Desde entonces imprime sin preguntar.
Notas: la activación de QZ Tray y el nombre de la impresora se configuran por empresa. Los pasos técnicos completos están en el instructivo QZ_TRAY_INSTALACION.md, que tiene el técnico.
Ver también: Imprimir una factura (Preview, A4 o directo a la impresora).

## Avisos al imprimir facturas con QZ Tray y qué hacer
Ruta: Menú > FACTURACION > FACTURAR > **IMPRIMIR** > **Preview**.
Cuando aparece un aviso de QZ Tray, la factura no se envía a la impresora y se abre la vista de impresión normal para imprimir de la forma de siempre.
- "QZ Tray no está instalado o no está abierto en este equipo": abra QZ Tray (o pida al técnico que lo instale) y vuelva a imprimir.
- "No se encontró la impresora ..." o "No hay impresora predeterminada configurada": la impresora no existe en Windows con ese nombre o el equipo no tiene impresora predeterminada. Avise al técnico.
- "La vista de impresión no devolvió un PDF" (o "devolvió un PDF vacío"): el formato de impresión configurado para su empresa no genera PDF. Avise al administrador o al técnico.
- QZ Tray muestra "Untrusted website" (sitio no confiable) o falla la firma: el equipo no tiene el certificado override.crt o no es el de su empresa. Avise al técnico.
- Falla QZ Tray y no se abre ninguna vista de impresión: el navegador bloqueó la ventana emergente. Permita las ventanas emergentes del sitio de posMe.
Ver también: Preparar un equipo para imprimir facturas con QZ Tray.

## Anular una factura
Ruta: Menú > FACTURACION > FACTURAR.
1. Busque la factura en la lista y ábrala.
2. Presione **ELIMINAR FAC** y confirme.
3. Si la factura ya estaba APLICADA, posMe genera automáticamente un documento de reversión: devuelve el inventario y, si era a crédito, anula el documento de crédito. Si se pagó con notas de crédito, ese monto se devuelve a las notas de crédito y al saldo del cliente. La factura queda en estado ANULADA.
4. Si la factura estaba solo REGISTRADA (sin aplicar), simplemente se elimina.
Restricciones: no se puede anular una factura de crédito que ya tiene abonos, ni una factura de un periodo contable cerrado. Se requiere permiso de eliminar en FACTURAR.
Ver también: Mayorizar y cerrar un ciclo contable.

## Pagar una factura con notas de crédito del cliente (NOTAS CRÉD.)
Ruta: Menú > FACTURACION > FACTURAR.
Úsela cuando el cliente tiene saldo a favor por notas de crédito (por ejemplo, de una devolución) y quiere usarlo para pagar una compra.
1. Cree la factura como siempre y elija el cliente. En la fila **NOTAS CRÉD.** de las formas de pago, posMe muestra **Disponible: X**, el saldo de notas de crédito del cliente en la moneda de la factura. Si cambia la moneda o el cliente, el saldo se vuelve a consultar.
2. Escriba en **NOTAS CRÉD.** solo el monto que pagará con notas de crédito. Debajo verá "Le quedará X" (saldo que le sobra al cliente) o "Máximo permitido: Y" si escribió de más.
3. Complete el resto del pago (efectivo, tarjeta, transferencia) si las notas de crédito no cubren todo, y aplique la factura.
4. posMe usa automáticamente las notas de crédito más antiguas del cliente primero; no tiene que elegirlas.
Notas: el saldo del cliente se descuenta cuando la factura queda APLICADA; mientras está REGISTRADA solo queda reservado en la factura. El vuelto nunca sale de las notas de crédito.
Ver también: Reglas y mensajes del pago con notas de crédito; Registrar una nota de crédito de cliente; Devolver productos facturados (Devolución).

## Reglas y mensajes del pago con notas de crédito
Ruta: Menú > FACTURACION > FACTURAR.
- Solo se aceptan en facturas de CONTADO. En una factura de crédito la fila **NOTAS CRÉD.** queda bloqueada en 0. Mensaje: "LAS NOTAS DE CREDITO SOLO SE ACEPTAN EN FACTURAS DE CONTADO".
- El monto no puede superar el saldo del cliente. Mensaje: "SALDO DE NOTAS DE CREDITO INSUFICIENTE: DISPONIBLE X".
- El monto no puede ser mayor que el total de la factura. Mensaje: "EL MONTO PAGADO CON NOTAS DE CREDITO (X) NO PUEDE SER MAYOR QUE EL TOTAL DE LA FACTURA (Y)".
- Lo pagado con notas de crédito no acumula puntos de fidelidad.
- Si anula una factura APLICADA que se pagó con notas de crédito, el monto se devuelve a esas notas de crédito y al saldo del cliente.
- En los reportes Resumen de ventas y Cierre de caja, lo pagado con notas de crédito se resta del efectivo, porque no es dinero recibido en caja.
Ver también: Pagar una factura con notas de crédito del cliente (NOTAS CRÉD.); Anular una factura.

## Devolver productos facturados (Devolución)
Ruta: Menú > FACTURACION > REMPLAZO. La lista se llama **DEVOLUCION DE PRODUCTOS FACTURADOS**.
<!-- REVISAR: el texto del menu (REMPLAZO) puede cambiar a DEVOLUCION segun el script SQL que ejecute el usuario; confirmar el nombre final en tb_menu_element -->
Úsela cuando el cliente regresa productos ya facturados. Al aplicarla, el cliente recibe una Nota de Crédito a su favor y los productos vuelven al inventario. La factura original no se modifica.
1. En la lista presione **Nuevo** (se abre **AGREGAR DEVOLUCION DE PRODUCTOS**).
2. En **Factura** presione **Examinar** y elija la factura. posMe llena el Cliente (no se puede cambiar), la Fecha de la factura, la Bodega, la **Moneda** (la Nota de Crédito se genera en la moneda de la factura) y los productos facturados. Use **Limpiar** para elegir otra factura.
3. En **Datos del documento** revise la **Fecha** y elija el **Estado**: REGISTRADO (pendiente, se puede editar) o APLICADO. Escriba un **Comentario** si desea.
4. En **Productos a devolver** presione **Agregar** y elija el **Producto facturado**. posMe muestra **Facturado**, **Ya devuelto**, **Disponible**, **Precio** y **Subtotal**. Escriba la **Cantidad**. Agregue un renglón por cada producto; para quitar renglones, márquelos y presione **Quitar**.
5. Revise el **Total estimado de la Nota de Crédito** y presione **Guardar**.
Para modificar una devolución REGISTRADA, selecciónela en la lista y presione **Editar**; para borrarla, **Eliminar**.
Ver también: Reglas y validaciones de la devolución de productos; Aplicar una devolución de productos (Nota de Crédito y Otra Entrada).

## Reglas y validaciones de la devolución de productos
Ruta: Menú > FACTURACION > REMPLAZO.
posMe no deja guardar la devolución si:
- La factura no está APLICADA o está ANULADA.
- Pasaron más días de los permitidos entre la fecha de la factura y la fecha de la devolución (por defecto 5 días, según la configuración de su empresa). La pantalla muestra el "Plazo máximo". Tampoco deja guardar con una Fecha anterior a la factura.
- La Cantidad es 0 o mayor que lo Disponible ("...SUPERA LA CANTIDAD DISPONIBLE PARA DEVOLVER"). Disponible = cantidad facturada menos lo Ya devuelto de ese producto en otras devoluciones de la misma factura.
- No agregó ningún producto a devolver.
- El total de la Nota de Crédito es 0 ("EL MONTO DE LA DEVOLUCION ES 0; NO SE PUEDE GENERAR LA NOTA DE CREDITO").
- Al aplicar, el producto devuelto no está asignado a la bodega de la factura.
- El ciclo contable de la fecha está cerrado.
Una misma factura puede tener varias devoluciones en días distintos, mientras quede cantidad Disponible y no pase el plazo.
Ver también: Devolver productos facturados (Devolución); Parámetros de la empresa: Devolución de productos.

## Aplicar una devolución de productos (Nota de Crédito y Otra Entrada)
Ruta: Menú > FACTURACION > REMPLAZO.
1. Abra la devolución REGISTRADA con **Editar**, elija el **Estado** APLICADO y presione **Guardar** (o créela directamente en APLICADO).
2. posMe genera automáticamente dos documentos ya aplicados: una **Nota de Crédito** a favor del cliente, en la moneda de la factura y por el total de la devolución (se suma al saldo de notas de crédito del cliente), y una **Otra entrada (productos devueltos)** en la bodega de la factura, por la que los productos vuelven al inventario.
3. Al abrir la devolución verá el recuadro **Documentos generados** con enlaces a la **Nota de Crédito aplicada** y a la **Otra entrada (productos devueltos)**, y el **Total de la Nota de Crédito**.
4. Presione **Imprimir** para obtener el PDF de la devolución (el formato lo define la configuración de su empresa).
Restricciones: una devolución con documentos generados queda en solo lectura; no se puede editar ni eliminar.
Notas: los documentos antiguos, hechos cuando esta pantalla era de sustitución, muestran **Otra salida (sustitución histórica)** en lugar de la Nota de Crédito. Si aparece "Aplicación pendiente", el documento ya generó documentos relacionados pero no terminó de aplicarse: solo puede cambiar el Estado.
Ver también: Preguntas frecuentes de la devolución de productos; Pagar una factura con notas de crédito del cliente (NOTAS CRÉD.).

## Preguntas frecuentes de la devolución de productos
Ruta: Menú > FACTURACION > REMPLAZO.
- ¿Por qué no puedo usar mi factura o me la rechaza? Revise que la factura esté APLICADA y no ANULADA, que no haya pasado el plazo máximo de días desde su fecha y que todavía tenga cantidad Disponible (si ya se devolvió toda, no queda nada por devolver).
- ¿Se le devuelve dinero al cliente? No en efectivo. Recibe una Nota de Crédito que puede usar para pagar otra factura de contado con la fila NOTAS CRÉD.
- ¿Y si el cliente quiere cambiar el producto por otro? Registre la devolución (genera la Nota de Crédito) y haga una factura nueva con el producto que se lleva, pagándola con la nota de crédito.
- ¿Se modifica la factura original? No. La factura queda igual; la devolución genera sus propios documentos.
- ¿Puedo corregir una devolución ya APLICADA? No se puede editar ni eliminar.
Ver también: Reglas y validaciones de la devolución de productos.

## Registrar un abono de un cliente
Ruta: Menú > CAJA > ABONO.
1. Entre a CAJA > ABONO y presione **Nuevo**.
2. Seleccione el cliente.
3. Presione **Agregar factura** y elija el documento (factura de crédito) al que se aplicará el abono.
4. Escriba el monto en **Total del abono** y lo recibido (Recibido NAC / Recibido EXT). posMe muestra Saldo inicial y Saldo final.
5. Presione **Guardar**. Al aplicarse, el abono se distribuye en las cuotas según la configuración de la empresa (vencidas primero).
6. Use **Ver movimientos** para ver los movimientos del documento.
Notas: puede recibir parte en córdobas (**Recibido NAC**) y parte en dólares (**Recibido EXT**); posMe convierte con el **Tipo de cambio** del día y muestra el **Cambio** correcto.
Ver también: CAJA > CANC FAC (cancelar el total de una factura de crédito) y CAJA > ABONO CAP (abono directo al capital).

## Cancelar una factura de crédito (pago total)
Ruta: Menú > CAJA > CANC FAC.
1. Presione **Nuevo** y seleccione el cliente.
2. Presione **Agregar documento** y elija la factura a cancelar.
3. Revise el monto y presione **Guardar**.

## Abono al capital
Ruta: Menú > CAJA > ABONO CAP.
1. Presione **Nuevo**, seleccione el cliente y el documento.
2. Indique el monto a abonar al capital y presione **Guardar**. <!-- REVISAR: efecto sobre la tabla de cuotas segun parametros -->

## Ver el estado de cuenta de un cliente
Ruta: Menú > CXC > REPORTES (Estado de cuenta / Estado del cliente).
Muestra todos los créditos del cliente, si va al día o atrasado y cuánto necesita para ponerse al día. No pide fechas: sale al día de hoy.
1. Entre a CXC > REPORTES y elija el reporte de estado de cuenta del cliente.
2. En **Cliente** presione **Buscar**, elija el cliente y presione **Ver reporte**. Con **Limpiar** borra lo elegido.
3. Use **Descargar PDF** para enviarlo al cliente o **Imprimir** para entregarlo en papel. **Otro cliente** regresa a la búsqueda.
De cada crédito muestra: producto, monto para ponerse al día, cuotas atrasadas con sus días de atraso, meses de atraso, total, pagado, saldo, próximas cuotas y últimos pagos. Los créditos cancelados salen al final.
Una cuota cuenta como atrasada desde el día siguiente a su vencimiento. Si aparece "Seleccione el cliente", falta elegir el cliente.
También puede preguntarle a Jordania: "¿Cuánto me debe <cliente>?".
<!-- REVISAR: nombre exacto del reporte en el menu de reportes de CXC -->

## Asignar clientes a un gestor de cobranza
Ruta: Menú > COBRANZA > GESTORES.
Sirve para indicar qué clientes visita cada gestor (cobrador o asesor) y en qué orden de visita (ruta de cobro).
1. En la lista de gestores presione **Nuevo**. Se abre **Agregar Cliente a un Asesor**.
2. En la tarjeta **Asignación**, en **Colaborador** presione **Buscar** y elija el gestor. Con **Limpiar** borra lo elegido.
3. En **Cliente** presione **Buscar** y elija el cliente que se le asigna.
4. Defina el orden de visita: escriba el número en **Orden No**, o en **Aplicar orden después de** presione **Buscar** y elija el cliente detrás del cual debe ir. Si elige un cliente en **Aplicar orden después de**, se usa ese en lugar del número.
5. Opcional: en la tarjeta **Referencias** complete **Referencia FAC**, **Referido**, **Tasa**, **Referencia 4**, **Referencia 5** y **Descripción**. <!-- REVISAR: uso de negocio de Referencia FAC, Referido y Tasa -->
6. Presione **Guardar**. En el teléfono el botón **Guardar** está en la barra inferior de la pantalla.
Mensajes de validación:
* "El Colaborador es requerido" / "El Cliente es requerido".
* "No puede ingresar valores negativos en el orden".
* "El Cliente es identico al siguiente orden indicado": el cliente no puede ser el mismo de **Aplicar orden después de**.
Notas: si deja **Orden No** vacío el cliente se agrega sin un número de orden fijo. Según la configuración de su empresa los nombres pueden cambiar (por ejemplo **Ruta** en lugar de **Colaborador** y "CLIENTES POR RUTAS" como título de la lista). <!-- REVISAR: confirmar si con Orden No vacio el cliente queda de ultimo en la ruta -->
Ver también: Cambiar el orden de visita o quitar un cliente de un gestor.

## Cambiar el orden de visita o quitar un cliente de un gestor
Ruta: Menú > COBRANZA > GESTORES.
Cambiar el gestor o el orden de visita de un cliente:
1. En la lista de gestores escriba en el buscador y presione el botón de la lupa para filtrar.
2. Seleccione la fila y presione **Editar**. Se abre **Editar Cliente a un Asesor**. Si no seleccionó una fila aparece "Debe de Seleccionar el Registros, para editarlo...".
3. Cambie **Colaborador**, **Cliente**, **Orden No** o **Aplicar orden después de** con los botones **Buscar** y **Limpiar**.
4. Presione **Guardar** (en el teléfono, en la barra inferior).
Al editar es obligatorio indicar el orden: si **Orden No** queda vacío o en 0 y no eligió **Aplicar orden después de**, aparece "Debe indicar el orden a ingresar el Cliente o debe ser mayor que 0". También se validan los mismos mensajes de la asignación.
Quitar un cliente de un gestor:
1. En la lista seleccione la fila y presione **Eliminar**, o dentro de **Editar Cliente a un Asesor** presione **Eliminar**.
2. Confirme el mensaje "Desea eliminar este Registro...".
Ver también: Asignar clientes a un gestor de cobranza.

## Cron de cobranza: qué es y para qué sirve (recordatorios automáticos por WhatsApp)
Ruta: Menú > COBRANZA > CRON.
La pantalla **CRON de cobranza** programa jobs (tareas automáticas) que envían por WhatsApp recordatorios de cuotas de crédito y de membresías, sin enviarlos a mano. Cada job se registra en el servicio cron-job.org, que lo ejecuta en el horario elegido (hora de Managua).
Arriba verá **Total de jobs**, **Activos**, **En baja** y **Configurados**, y debajo la lista **Jobs programados** (máximo 20 jobs). Cada job muestra su estado:
- **Configurado**: guardado, pero todavía no se ejecuta.
- **Activo**: registrado en cron-job.org; se ejecuta según su horario.
- **En baja**: detenido; conserva su configuración y se puede levantar otra vez.
También muestra los tipos, el horario, **Última ejecución** (con Candidatos, Encolados y Omitidos), la fecha de creación y la URL registrada (el token aparece oculto con asteriscos). El botón **Actualizar** refresca la lista.
Requisitos:
- La clave de cron-job.org configurada por soporte. Si falta aparece "Falta configurar el parámetro CXC_ADVERTISING_CRONJOB_API_KEY: puede crear y probar jobs, pero no levantarlos.".
- El envío automático de Campañas de WhatsApp levantado: el cron solo deja los mensajes en la cola. Si no está activo aparece "Los mensajes quedan en cola hasta que levante el envío automático en Campañas de WhatsApp.".
- posMe en un servidor accesible desde Internet (cron-job.org debe poder llamarlo).
Ver también: Cron de cobranza: crear o editar un job; Campañas de WhatsApp: levantar o dar de baja el envío automático (cron job).

## Cron de cobranza: crear o editar un job
Ruta: Menú > COBRANZA > CRON.
1. Presione **Nuevo job** (o **Editar** en un job). Se abre **Nuevo job** o **Editar job**.
2. En **Datos del job** escriba **Nombre** (3 a 100 caracteres, sin emojis). **Nombre de sistema** se sugiere desde el nombre: minúsculas, números y guion bajo (3 a 50), no se repite y no se puede cambiar al editar porque forma parte de la URL del cron.
3. En **Tipos de recordatorio** active uno o ambos: **Cobranza: cuotas de crédito** y **Membresías por vencer / vencidas**.
4. En **Frecuencia**, en **Se ejecuta** elija **Todos los días** (con **Hora**), **Cada cierta cantidad de horas** (**Desde la hora** y **Cada** 1 a 23 horas), **Cada cierta cantidad de minutos** (**Cada** 5, 10, 15, 20 o 30 minutos, todo el día) o **Días de la semana** (**Hora** y al menos un día). El recuadro azul muestra el horario resultante.
5. Complete los parámetros y el **Mensaje** de cada tipo activado.
6. Presione **Guardar**. Aparece "Job creado. Use «Levantar» para registrarlo en cron-job.org." o "Job actualizado.".
Notas:
- El job nuevo queda **Configurado**: no envía nada hasta presionar **Levantar**.
- Si edita un job activo y cambia la frecuencia, también se actualiza en cron-job.org.
- Con frecuencia por horas o minutos, cada cliente recibe como máximo un recordatorio de cuotas por día.
- Mensajes: "Active al menos un tipo de recordatorio.", "Seleccione al menos un día de la semana.", "Ya existe un job con el nombre de sistema «...».", "Llegó al máximo de 20 jobs.".
Ver también: Cron de cobranza: parámetros del recordatorio de cuotas de crédito; Cron de cobranza: escribir el mensaje del recordatorio (variables y límite de caracteres).

## Cron de cobranza: parámetros del recordatorio de cuotas de crédito
Ruta: Menú > COBRANZA > CRON > **Nuevo job** o **Editar** > tarjeta **Cobranza: cuotas de crédito**.
Envía un mensaje por cliente y moneda con el total de sus cuotas pendientes dentro del rango.
- **Cuotas a notificar**: **Cuotas atrasadas** o **Cuotas por vencer**. Los demás campos cambian según la opción.
Con **Cuotas atrasadas**:
- **Días de atraso mínimo** y **Días de atraso máximo** (0 a 3650; por defecto 1 y 30): solo cuotas con ese atraso. El mínimo no puede ser mayor que el máximo.
- **Repetir cada N días de atraso** (1 a 365; por defecto 1): con 1 avisa todos los días; con 7 avisa el día que llega al atraso mínimo y luego cada 7 días.
Con **Cuotas por vencer**:
- **Días antes del vencimiento** (0 a 60; por defecto 3): cuotas que vencen desde mañana hasta esa cantidad de días; con 0, las que vencen hoy.
- **Solo clientes con cuotas vencidas** (Sí/No; por defecto Sí): con Sí solo avisa a los clientes que además ya tienen alguna cuota atrasada.
En ambos casos:
- **Máximo de mensajes por ejecución** (1 a 1000; por defecto 200).
Variables del mensaje: {cliente}, {monto}, {moneda}, {fecha} (cuota más antigua del rango), {dias} (días de atraso o días que faltan), {documentos}, {codigo} (código del cliente) y {empresa}.
Ver también: Cron de cobranza: reglas de envío.

## Cron de cobranza: parámetros del recordatorio de membresías
Ruta: Menú > COBRANZA > CRON > **Nuevo job** o **Editar** > tarjeta **Membresías por vencer / vencidas**.
Solo envía en empresas que registran la asistencia por membresía (gimnasios); en las demás este tipo no envía nada. Avisa al pagador o al beneficiario según la configuración de su empresa, igual que los recordatorios de membresías.
- **Días antes del vencimiento** (0 a 60; por defecto 3): avisa cuando el **Pagado hasta** vence hoy o dentro de esos días.
- **Días máximos de vencida** (0 a 365; por defecto 0): hasta cuántos días después de vencida se sigue avisando si el cliente no ha vuelto a asistir. Con 0 no se avisan las membresías vencidas.
- **Repetir saldo vencido cada N días** (1 a 365; por defecto 3): cada cuántos días se repite el aviso de una factura de membresía con saldo vencido.
- **Máximo de mensajes por ejecución** (1 a 1000; por defecto 200).
Variables del mensaje: {cliente}, {fecha} (pagado hasta), {dias}, {codigo} (código del cliente), {empresa} y {plan} (plan de la membresía).
Ver también: Recordatorios de WhatsApp de membresías de gimnasio: qué avisan y a quién; Cron de cobranza: reglas de envío.

## Cron de cobranza: escribir el mensaje del recordatorio (variables y límite de caracteres)
Ruta: Menú > COBRANZA > CRON > **Nuevo job** o **Editar** > campo **Mensaje** de cada tipo.
1. Escriba el texto en **Mensaje** (obligatorio).
2. Para poner un dato del cliente toque una variable de la barra, por ejemplo {cliente}; se inserta donde está el cursor. Las variables se escriben con una sola llave.
3. Use *negrita* y _cursiva_ como en WhatsApp.
4. **Usar mensaje sugerido** reemplaza el texto por el mensaje que trae posMe.
Límites y avisos:
- Máximo 1,000 caracteres; el contador **N / 1,000** se pone en rojo al pasarse y aparece "El mensaje no puede superar 1,000 caracteres.".
- Las tildes, la ñ y sobre todo los emojis ocupan más espacio al guardarse. Si un mensaje largo con muchos emojis no se guarda ("La plantilla del tipo ... es demasiado larga."), acórtelo o quite emojis.
- Si escribe una variable que no existe aparece "Variables no reconocidas (se enviarán tal cual): ..." y el texto se envía sin reemplazar.
- Si deja el mensaje vacío, al guardar aparece el aviso "escriba el mensaje" junto al nombre del tipo.
Ver también: Cron de cobranza: probar un job (vista previa sin enviar).

## Cron de cobranza: probar un job (vista previa sin enviar)
Ruta: Menú > COBRANZA > CRON.
1. Guarde los cambios del job: la prueba usa la configuración guardada.
2. En el job presione **Probar**. Se abre **Prueba: nombre del job** con "Calculando destinatarios...".
3. Revise **Candidatos**, **Se encolarían** y **Omitidos**.
4. En **Vista previa** verá hasta 20 mensajes con el teléfono, el tipo y el texto ya armado con los datos del cliente.
5. Presione **Cerrar**.
Notas:
- Es una simulación con los datos de hoy: "Simulación: no se encoló ningún mensaje ni se marcó la ejecución.". No envía nada ni afecta los envíos del día.
- Funciona aunque el job no esté activo y aunque falte la clave de cron-job.org.
- Si no hay a quién enviar aparece "Hoy no hay clientes que cumplan las condiciones del job.".
Ver también: Cron de cobranza: levantar, detener o eliminar un job.

## Cron de cobranza: levantar, detener o eliminar un job
Ruta: Menú > COBRANZA > CRON.
Levantar (empezar a enviar):
1. En el job presione **Levantar** y confirme "Se registrará «...» en cron-job.org con el horario: ... ¿Desea continuar?".
2. Aparece "Job levantado: se ejecutará según su horario." y el estado cambia a **Activo**. Sin la clave de cron-job.org el botón queda deshabilitado.
Detener:
1. En un job activo presione **Detener** y confirme. Se da de baja en cron-job.org, deja de enviar recordatorios y queda **En baja** con su configuración.
2. La URL anterior deja de funcionar aunque alguien la llame. Al levantarlo de nuevo se genera una URL nueva.
Eliminar:
1. Presione **Eliminar** y confirme "Se eliminará «...». ... Esta acción no se puede deshacer.". Si está activo, primero se da de baja en cron-job.org.
Notas: mientras se procesa una acción los botones del job quedan deshabilitados ("Procesando..."). Use **Actualizar** para ver el estado más reciente. Si aparece "No se registró el job en cron-job.org. Revise el estado e intente de nuevo.", presione **Actualizar** y vuelva a intentar.
Ver también: Cron de cobranza: errores comunes.

## Cron de cobranza: reglas de envío
Ruta: Menú > COBRANZA > CRON.
- Solo reciben mensaje los clientes con **Permite cobro por whatsapp** marcado en su ficha y un teléfono válido; los que no tienen teléfono se cuentan como Omitidos.
- Cuotas: un mensaje por cliente y moneda por día en cada job. Con frecuencia por horas o minutos las cuotas se procesan una sola vez al día.
- Cada horario se ejecuta una sola vez: si cron-job.org llama dos veces en el mismo horario, la segunda no envía nada.
- **Máximo de mensajes por ejecución**: los clientes que pasan del máximo se cuentan como Omitidos.
- Membresías: comparten el control con los recordatorios de WhatsApp de membresías: el mismo aviso no se repite el mismo día ni pasa del máximo por período pagado, aunque lo envíe otro job o el recordatorio automático.
- Los mensajes van a la cola de envío de WhatsApp y salen solo cuando el envío automático de Campañas de WhatsApp está activo.
- La clave de cron-job.org tiene un límite de 100 peticiones por día, compartido con Campañas de WhatsApp. Levantar, detener, eliminar un job activo o cambiar su frecuencia consume ese límite.
Ver también: Cron de cobranza: errores comunes; Avisos automáticos por WhatsApp: cuándo llegan (cola de envío).

## Cron de cobranza: errores comunes
Ruta: Menú > COBRANZA > CRON.
- "Falta configurar el parámetro CXC_ADVERTISING_CRONJOB_API_KEY." o "Configure el parámetro CXC_ADVERTISING_CRONJOB_API_KEY.": no hay clave de cron-job.org. Puede crear y probar jobs, pero no levantarlos; pida a soporte de posMe que la configure.
- "cron-job.org: API key inválida (401)...": la clave no es correcta. Avise a soporte.
- "Cuota de cron-job.org agotada (100 peticiones/día...). Intente más tarde.": se llegó al límite diario (compartido con Campañas de WhatsApp). Espere e intente más tarde.
- "cron-job.org: servicio no disponible (...). Intente más tarde.": el servicio no responde.
- "La URL del job supera los 255 caracteres; acorte el nombre de sistema.": cree el job con un nombre de sistema más corto.
- "La configuración del job excede el tamaño permitido (2000 caracteres).": reduzca la configuración del job.
- "El servidor no respondió como se esperaba. Es posible que su sesión haya vencido...": recargue la página e inicie sesión.
- El job está **Activo** pero no llegan mensajes: revise que el envío automático de Campañas de WhatsApp esté levantado y que los clientes tengan **Permite cobro por whatsapp**. Use **Probar** para ver a quién se enviaría hoy.
Ver también: Cron de cobranza: reglas de envío; Campañas de WhatsApp: errores al levantar el envío automático (cron job).

## Crear un cliente
Ruta: Menú > CXC > CLIENTES. La lista se llama **LISTA DE CLIENTES**. Según la configuración de su empresa, títulos, campos y pestañas pueden cambiar.
1. Presione **Nuevo**.
2. Pestaña **Informacion**: en **Datos generales** complete **Nombres**, **Apellidos**, **Nombre completo**, **Nombre comercial**, **Sexo**, **Tipo Identificacion**, **Identificacion** y **Telefono**. En **Clasificacion** elija **Estado** y **Tipo**.
3. Pestañas **Telefonos.** y **Email.**: **Agregar**, complete la ventana y presione **Aceptar**.
4. Pestaña **Referencias.**: **Agente** y **Cliente Referente** usan **Buscar** y **Limpiar**.
5. Si comprará a crédito: en **CXC.** indique **Moneda**, **Tipo de Pago**, **Condicion de Pago** y **Limite Credito US$**. En **CXC Lineas.** presione **Agregar**, complete **Linea**, **Limite de Credito**, **Balance**, **Interes Anual (%)**, **Frecuencia de Pago**, **Plan** y **No Pagos**, y presione **Aceptar**.
6. En **Mas** están **Direccion** y **Recordatorio**.
7. Presione **Guardar** (en el teléfono, en la barra inferior).
Mensajes: "Escribir la Identificacion", "Escribir el sexo", "Escribir Primer Nombre", "Escribir Segundo Nombre", "Escribir Nombre Legal", "Escribir Nombre Comercial", "La linea ya esta configurada" y, según la configuración, "Error identificacion del cliente ya existe.".
Notas: **Limite de Credito** y **Balance** traen un valor inicial alto: revíselos. Si no agrega líneas, se asigna una predeterminada con límite 300,000.00.
Para modificarlo, selecciónelo y presione **Editar**. Si el balance de una línea supera su límite, al guardar el sistema ajusta automáticamente el balance al valor del límite.
Ver también: Crear una línea de crédito; Importar clientes desde Excel (importación de clientes); Imprimir la ficha o el carnet de un cliente.
<!-- REVISAR: Forma de Pago pide datos de tarjeta y CVC; uso sin documentar -->

## Imprimir la ficha o el carnet de un cliente
Ruta: Menú > CXC > CLIENTES.
1. En **LISTA DE CLIENTES** seleccione el cliente y presione **Editar**.
2. Si quiere que salga la foto: en la pestaña **Referencias.** use **Buscar Foto**, elija la imagen y presione **Guardar**.
3. Presione el botón **Carnet** (arriba, junto a **Atras**). Se abre en una pestaña nueva un PDF que puede imprimir o descargar.
Según la configuración de su empresa, el PDF sale en uno de estos formatos:
- Carnet pequeño con los datos del cliente y un código QR (formato general).
- **Ficha del cliente** en hoja A4 con todos los datos del perfil (por ejemplo, en lotificadoras).
Notas: el botón aparece solo al editar un cliente ya guardado. En la ficha A4, si el cliente no tiene foto se muestra "SIN FOTO", y si tiene muchas líneas de crédito la ficha continúa en una segunda hoja.
Ver también: Qué contiene la ficha del cliente (hoja A4); Crear un cliente.
<!-- REVISAR: el boton que genera el PDF se llama "Carnet"; el boton "Imprimir" de la misma pantalla esta oculto por defecto y no tiene accion en la vista; confirmar si alguna empresa lo usa -->

## Qué contiene la ficha del cliente (hoja A4)
Ruta: Menú > CXC > CLIENTES > **Editar** > **Carnet** (empresas con formato de ficha).
- Encabezado: logo, nombre, dirección y teléfono de la empresa; código del cliente y fecha de impresión.
- Perfil: foto, nombre completo, tipo y número de identificación, teléfono, estado, tipo y clasificación.
- Datos generales: nombres, apellidos, nombre completo, nombre comercial, identificación, nacimiento, sexo, estado civil, profesión u oficio, fecha de registro y de contacto.
- Clasificación: estado, clasificación, tipo, categoría, subcategoría, tipo de firma, agente y cliente referente.
- Ubicación: país, departamento, municipio, domicilio y dirección.
- Comercial y crédito: moneda, tipo y condición de pago, cuenta contable, ingresos, límite y balance de crédito en US$, presupuesto, balances C$ y US$, puntos y permisos de WhatsApp (publicidad / cobro).
- Referencias 1 a 5, con los nombres configurados para su empresa.
- Tablas de teléfonos, correos y líneas de crédito (línea, cuenta, moneda, límite, balance, interés, plazo, frecuencia, apertura y estado).
- Líneas de firma (cliente y revisado/autorizado) y pie con el usuario que imprimió y la fecha.
Ver también: Imprimir la ficha o el carnet de un cliente.

## Importar clientes desde Excel (importación de clientes)
Ruta: Menú > CXC > IMPORTACION DE CLIENTES. La pantalla se llama **Importación de clientes**.
Sirve para crear muchos clientes de una vez a partir de un archivo Excel o CSV, en lugar de registrarlos uno por uno.
1. Presione **Descargar plantilla** y llene el archivo (una fila por cliente).
2. Cargue el archivo en **Archivo de clientes**.
3. Presione **Validar** para revisar todas las filas.
4. Presione **Importar N filas válidas** y espere a que termine la ventana de progreso.
5. Presione **Descargar resultados** para guardar qué se importó y qué no.
Por cada cliente se crea lo mismo que en el registro manual: datos del cliente, línea de crédito por defecto, asignación a los colaboradores y teléfono principal.
Restricciones: el rol del usuario debe tener permiso sobre la pantalla para ver la opción y para crear clientes. Si el permiso se acaba de asignar, cierre sesión y vuelva a entrar. Si faltan valores por defecto de clientes en la configuración de su empresa, aparece "Faltan parámetros de la empresa para importar clientes..." y debe configurarlos antes.
Notas: la descarga de la plantilla y la lectura del archivo necesitan conexión a internet.
Ver también: Importar clientes: llenar la plantilla (columnas y reglas); Importar clientes: cargar, validar e importar; Importar clientes: importar también las filas con error; Importar clientes: ventana de progreso y resultados; Importar clientes: errores frecuentes; Crear un cliente.
<!-- REVISAR: el registro del menú IMPORTACION DE CLIENTES (CXC) no está en los seeds del repositorio; confirmar nombre y ubicación en el menú -->

## Importar clientes: llenar la plantilla (columnas y reglas)
Ruta: Menú > CXC > IMPORTACION DE CLIENTES > **Descargar plantilla**.
Columnas: **Código**, **Nombre**, **Apellido**, **Teléfono**, **País**, **Departamento**, **Municipio**, **Dirección**, **Nombre comercial**, **Nombre legal**, **Tipo de identificación** y **Cédula**. Solo **Nombre** es obligatorio.
Reglas:
- El código del cliente lo genera el sistema. El **Código** del archivo se guarda como Referencia 1 del cliente.
- Si **Cédula** viene vacía, se usa como identificación el código generado por el sistema.
- Si **Nombre comercial** o **Nombre legal** vienen vacíos, se usa Nombre + Apellido.
- **País**, **Departamento**, **Municipio** y **Tipo de identificación** se escriben con el nombre tal como está en el sistema (no importan mayúsculas ni tildes). Deben corresponder entre sí: el municipio debe ser del departamento y el departamento del país.
- Si esas columnas vienen vacías, se usan los valores por defecto de su empresa.
- Ningún texto puede pasar de 250 caracteres.
Para consultar los nombres válidos abra el panel **Valores válidos**: muestra tipos de identificación, países, y departamentos y municipios con filtros **País**, **Departamento** y **Buscar**.
Consejos: dé formato de texto a las columnas **Cédula**, **Código** y **Teléfono** para no perder ceros a la izquierda. Si usa CSV, no lo abra en Excel antes de importar (Excel puede cambiar esos valores). Las columnas que no reconoce se ignoran y las que faltan se envían vacías.

## Importar clientes: cargar, validar e importar
Ruta: Menú > CXC > IMPORTACION DE CLIENTES.
1. En **Archivo de clientes** haga clic en **Seleccione un archivo .xlsx, .xls o .csv**. Se aceptan archivos de máximo 5 MB y 5,000 filas; la primera fila debe tener los títulos de columna (al menos **Nombre**).
2. Revise la **Vista previa**: las filas con posibles problemas se marcan en amarillo. Para cambiar el archivo use **Cambiar archivo** o **Quitar**.
3. Presione **Validar**. El sistema revisa todas las filas y muestra los contadores **Filas**, **Válidas** y **Con error**; cada error aparece en la celda que lo causa. Marque **Solo filas con error** para verlas.
4. Corrija el archivo si lo desea, cárguelo de nuevo y presione **Validar de nuevo**.
5. Presione **Importar N filas válidas** y confirme el mensaje "Se crearán N clientes en lotes de 20...".
Notas: las filas con error no se importan, salvo que marque **Importar también filas con error**; las válidas sí. Una vez importadas filas de un archivo ya no se puede volver a validar: para corregir las filas con error, páselas a un archivo nuevo. En el teléfono, **Validar** e **Importar** están en la barra inferior.
Ver también: Importar clientes: importar también las filas con error; Importar clientes: ventana de progreso y resultados; Importar clientes: errores frecuentes.

## Importar clientes: importar también las filas con error
Ruta: Menú > CXC > IMPORTACION DE CLIENTES > **Vista previa**.
Junto a **Solo filas con error** está la casilla **Importar también filas con error**.
- Sin marcarla: se importan solo las filas válidas (como siempre).
- Marcada: el botón cambia a **Importar N filas** e importa también las filas con error, corrigiéndolas así:
  - Nombre vacío: se usa el código; si no hay, la cédula; si tampoco, "SIN NOMBRE".
  - Textos de más de 250 caracteres: se recortan.
  - Tipo de identificación que no existe: se usa el tipo por defecto de su empresa.
  - País, departamento o municipio que no existe: los tres toman los valores por defecto de su empresa.
  - Código o cédula repetidos (en el archivo o ya registrados en el sistema): el cliente se crea igual y queda duplicado.
1. Presione **Validar**.
2. Marque **Importar también filas con error**.
3. Presione **Importar N filas**. La confirmación indica cuántas filas con error se incluirán.
4. En **Descargar resultados**, esas filas aparecen con el mensaje "Importado con correcciones. Errores originales: ..." para que las revise después.
Volver a intentar: si una importación terminó con filas rechazadas, marque la casilla y presione otra vez **Importar N filas**. Solo se envían las pendientes; las ya importadas no se repiten.
Advertencia: use esta opción con cuidado, porque puede crear clientes duplicados. Un cliente duplicado se corrige inactivándolo.
Ver también: Importar clientes: errores frecuentes; Importar clientes: ventana de progreso y resultados.

## Importar clientes: ventana de progreso y resultados
Ruta: Menú > CXC > IMPORTACION DE CLIENTES > **Importar N filas válidas**.
Al importar se abre la ventana **Importando clientes**:
- Una barra con el porcentaje y "X de Y".
- Contadores **Importados**, **Fallidos** y **Pendientes**.
- Un **Registro** con el resultado de cada lote de 20 clientes.
Restricciones: no cierre ni recargue la página mientras se importa.
Cancelar: presione **Cancelar**. La importación se detiene al terminar el lote actual; los clientes ya creados se quedan.
Al terminar, la ventana cambia a **Importación finalizada** con el resumen. Presione **Descargar resultados** para obtener un Excel con Fila, Código, Nombre, Apellido, Cédula, Código de sistema, Estado y Mensaje. También puede descargarlo debajo de la vista previa después de cerrar la ventana con **Cerrar**.
Notas: las filas ya importadas no se vuelven a enviar. En la vista previa cada fila importada muestra el código de cliente que generó el sistema.

## Importar clientes: errores frecuentes
Ruta: Menú > CXC > IMPORTACION DE CLIENTES.
- "El nombre es obligatorio.": la fila no tiene **Nombre**.
- "La cédula '...' ya existe en el cliente ...": ya hay un cliente con esa cédula. Igual con "El código '...' ya existe...".
- "... está repetido en el archivo (filas ...)": la misma cédula o código aparece en varias filas del archivo.
- "El tipo de identificación '...' no existe. Valores válidos: ...": está mal escrito; copie el nombre del panel **Valores válidos**.
- "El municipio '...' no existe en el departamento '...'": el municipio es de otro departamento (igual para departamento y país).
- "El campo ... tiene N caracteres; el máximo es 250.": acorte el texto.
- "El archivo no tiene la columna "Nombre" en la primera fila.", "El archivo supera los 5 MB." o "Formato no permitido.": revise el archivo o use la plantilla.
Las filas con error no se importan; las válidas sí. Si necesita importarlas igual, vea Importar clientes: importar también las filas con error.
Ver también: Importar clientes: llenar la plantilla (columnas y reglas).

## Crear un producto
Ruta: Menú > INVENTARIO > PRODUCTO.
1. Presione **Nuevo**.
2. En **Informacion** complete *Nombre, *UM (unidad de medida), categoría, código de barras y *Estado.
3. En la pestaña **Bodegas** use **Agregar bodega** para indicar en qué bodegas existe.
4. En la pestaña **Precios** escriba los precios (público, por mayor, crédito...). En la columna **% Utilidad** (entre Precio y Comision) puede escribir el precio en monto y el % se calcula solo, o escribir el % y el precio se calcula solo.
5. Opcional: pestaña **Sku** para presentaciones (caja, paquete) con **Agregar SKU**.
6. Presione **Guardar**.
Notas sobre **% Utilidad** (igual al crear y al editar un producto):
- % = (precio × 100 / costo) − 100; precio = costo × (100 + %) / 100.
- Si cambia el costo del producto, se conserva el precio y se recalcula el %.
- Si el costo es 0, el % queda bloqueado (dice "Sin costo") y el precio se escribe en monto.
- Al guardar se guardan el precio y su % (calculado con el costo del producto).

## Cambiar precios de productos
Ruta: Menú > FACTURACION > PRECIOS. La lista se llama **LISTA DE PRECIO**. Aquí se cambian los precios de toda una lista con un archivo.
Para un solo producto use Menú > INVENTARIO > PRODUCTO, pestaña **Precios** (lista predeterminada de su empresa).
1. Seleccione la lista y presione **Editar**. Para una lista nueva presione **Nuevo**, indique **Fecha Inicial**, **Fecha Final**, **Nombre** y **Estado**, y presione **Guardar**.
2. En la tarjeta **Archivo de precios** presione **Generar y descargar archivo**. Se crea el archivo list_price_(número de lista)_(fecha).csv con los precios actuales y se descarga de inmediato.
3. Abra el archivo y, por cada producto, cambie el precio en valor o en % sobre el costo, y la comisión. No modifique los títulos de columna ni **Codigo**.
4. Súbalo con el botón **Subir** (abre el administrador de archivos; también puede usar **Mas** > **Archivos**).
5. Presione **Refrescar** y elija el archivo en **Archivo para actualizar precios** (el más reciente sale primero). **Descargar** baja el archivo elegido.
6. Presione **Procesar archivo** y confirme. Aparece el **Resumen del procesamiento**.
Notas:
- **Guardar** solo guarda fechas, nombre, estado y nota; no procesa precios.
- Solo cambian los precios modificados; los productos que no vienen en el archivo conservan su precio.
- No use list_price_default.csv (creado con la lista nueva): sus columnas son distintas.
- La columna **Costo** no cambia el costo del producto.
- Para procesar, el estado de la lista debe permitir edición total.
<!-- REVISAR: Imprimir abre una página en blanco; el cuadro Buscar de la lista no tiene acción -->
<!-- REVISAR: efecto de Fecha Inicial, Fecha Final y Estado al facturar -->

## Archivo de precios: columnas y cálculo por valor o por porcentaje
Ruta: Menú > FACTURACION > PRECIOS > Editar, tarjeta **Archivo de precios**.
Columnas del archivo: **Codigo**, **Descripcion**, **Costo** y, por cada tipo de precio (por ejemplo PUBLICO):
- (número)-(TIPO)-abs: precio en valor.
- (número)-(TIPO)-%: porcentaje de ganancia sobre el costo.
- (número)-COMISION%-abs: comisión.
Cómo se calcula al procesar, por producto y tipo de precio:
1. Si cambió el valor, se guarda el valor y se calcula el %: (precio × 100 / costo) − 100.
2. Si no cambió el valor pero sí el %, se guarda el % y se calcula el precio: costo × (100 + %) / 100, redondeado a 2 decimales.
3. Si cambian ambos, manda el valor.
4. La comisión se guarda tal como viene.
Notas:
- Si el costo del producto es 0 no se puede calcular el precio por %: escriba el precio en valor.
- Se aceptan columnas separadas por coma (,) o punto y coma (;) y números con coma de miles (1,500.25).

## Resumen del procesamiento del archivo de precios (productos no procesados)
Ruta: Menú > FACTURACION > PRECIOS > Editar > **Procesar archivo**.
Después de procesar aparece **Resumen del procesamiento** con:
- Indicadores: **Productos leidos**, **Productos actualizados**, **Precios cambiados**, **Sin cambio** y **Con error**.
- Una tabla con **Codigo**, **Producto**, **Tipo**, **Costo**, **Precio ant.**, **Precio nuevo**, **% ant.**, **% nuevo**, **Comision** (anterior → nueva) y **Cambio por** (Valor, % o Comision). Puede mostrar 10, 25, 50 o 100 por página y buscar por código, producto o tipo de precio.
- **Productos no procesados**: tabla con **Linea**, **Codigo**, **Producto** y **Motivo**.
Restricciones: si un producto tiene un valor que no es número, un precio negativo o no existe (o está inactivo), no se guarda ninguno de sus precios y aparece en **Productos no procesados**; los demás productos sí se actualizan.
Mensajes: "Seleccione el archivo a procesar. Si lo acaba de subir presione refrescar."; "No hubo cambios de precio en el archivo".

## Crear una tarjeta de fidelidad
Ruta: Menú > VENTAS > FIDELIDAD. La lista se llama **LISTA DE TARJETAS DE FIDELIDAD**.
1. Presione **Nuevo**. Se abre la pantalla de la tarjeta.
2. En la tarjeta **Tarjeta** indique **Fecha** (arranca en hoy), **Estado**, **Meta**, **Puntos** y **Telefono Cliente**. **Meta** es obligatoria y no puede ser 0.
3. En la tarjeta **Premio y referencias** complete **Premio**. Opcional: **Referencia 1**, **Referencia 2** y **Comentario**.
4. Presione **Guardar** (en el teléfono, en la barra inferior). La tarjeta queda abierta con su número.
Mensajes de validación: "Ingrese la Fecha", "La meta no puede estar vacia" y "Escribir numero de telefono".
Notas:
- **Puntos** no puede superar **Meta**: si escribe más, el campo vuelve a su valor anterior sin mostrar mensaje.
- Los puntos se escriben a mano en la tarjeta. Al facturar no se suman solos.
- **Imprimir** genera la tarjeta en PDF.
Para modificarla, selecciónela en la lista y presione **Editar**, o escriba su número en **Buscar por número…** y presione el botón de buscar. Arriba tiene **Nuevo**, **Atras**, **Eliminar**, **Imprimir** y **Guardar**; en **Mas** > **Archivos** adjunta documentos en una ventana nueva. Según su estado, la tarjeta puede no permitir cambios, permitir solo cambiar el **Estado** o no permitir eliminarla.
<!-- REVISAR: nombres de los estados de la tarjeta y efecto de cada uno -->
<!-- REVISAR: Buscar por número no filtra por tipo de documento; puede abrir otro documento con el mismo número -->

## Ajustar el inventario
Ruta: Menú > INVENTARIO > AJUSTE.
1. Presione **Nuevo**, elija la bodega y la fecha.
2. Use **Agregar producto** para cada producto e indique la cantidad.
3. Presione **Guardar** y aplique el documento para que afecte la existencia.
Otras opciones: INVENTARIO > O. ENTRADAS (otras entradas), INVENTARIO > O. SALIDAS (otras salidas), INVENTARIO > T. SALIDA y T. ENTRADA (traslados entre bodegas).

## Imprimir códigos de barra de productos (OPERACIONES o acciones sobre productos)
Ruta: Menú > INVENTARIO > OPERACIONES. La lista se llama **ACCIONES SOBRE PRODUCTOS**.
1. En la fila de cada producto escriba cuántas etiquetas quiere imprimir. Deje vacío o en 0 los que no quiera imprimir.
2. Presione **Imprimir codigo de barra**.
Según la configuración de su empresa, las etiquetas se abren en una pestaña nueva para imprimirlas o se envían directamente a la impresora de etiquetas, con o sin precio.
Si no escribió ninguna cantidad aparece "Seleccionar el Registro...".
Notas:
- Si un producto no tiene código de barra, al imprimir el sistema le asigna uno (la letra B más su código) y lo guarda en el producto.
- Escriba las cantidades e imprima sin cambiar de página ni filtrar la tabla: solo se toman los productos que se ven en ese momento.
Ver también: Crear un producto.
<!-- REVISAR: nombre de la columna de cantidad y demás columnas de la lista; el cuadro Buscar… de esta lista no tiene ninguna acción programada; confirmar si se ve el cuadro Filtro: de la tabla -->

## Ejecutar procesos de inventario (salidas por fórmulas y XML para Encuentra24)
Ruta: Menú > INVENTARIO > PROCESOS. La pantalla se llama **Procesos de inventario** y tiene dos tarjetas.
Salidas de inventario por fórmulas: crea la salida de inventario de los productos que componen a los productos formulados vendidos en el ciclo elegido.
1. En la tarjeta **Salidas de inventario por fórmulas** elija **Periodo**. Solo aparecen los periodos sin cerrar.
2. Elija **Ciclo**. La lista se llena al elegir el periodo.
3. Presione **Aceptar** y confirme "Desea Realizar la salidas de inventarios de las facturas con productos formulados.".
Al terminar aparece "success". Si aparece "problemas en el proceso de cierre", el proceso no terminó bien; por ejemplo, cuando el ciclo ya está cerrado.
Notas: toma solo facturas en estado APLICADO. La salida se registra en la bodega predeterminada de la configuración de su empresa. Elija siempre **Periodo** y **Ciclo** antes de **Aceptar**.
XML para Encuentra24:
1. En la tarjeta **XML para Encuentra24** presione **Aceptar**. Se abre una pestaña nueva y se descarga un archivo XML con los inmuebles.
<!-- REVISAR: sin Periodo ni Ciclo la pantalla no avisa y el proceso podría tomar facturas de todos los periodos; confirmar si repetir el proceso duplica salidas; el XML solo incluye un inmueble y lleva datos de contacto fijos en el código -->

## Ver, reactivar o eliminar inmuebles desactivados (INMUEBLES DESAC)
Ruta: Menú > INVENTARIO > INMUEBLES DESAC. La lista se llama **LISTA DE INMUEBLES DESACTIVADOS**.
Reactivar un inmueble:
1. Seleccione la fila en la lista.
2. Presione **Editar**. Se abre la pantalla de edición del inmueble.
Importante: **Editar** reactiva el inmueble en ese momento, sin pedir confirmación y aunque luego no presione **Guardar**.
Si no seleccionó ninguna fila aparece "Seleccionar el Registro...".
Volver a desactivarlo: en la pantalla de edición presione **Eliminar** y confirme "Desea eliminar este Registro...". El botón puede no aparecer según la configuración de su empresa. Según su empresa, si tiene existencias aparece "EL REGISTRO NO PUEDE SER ELIMINADO, SU CANTIDAD ES MAYOR QUE 0". En esta lista no hay botón para borrar un inmueble definitivamente.
Notas:
- El cuadro **Buscar…** busca por código solo entre los registros activos. Con un inmueble desactivado responde "NO SE ENCONTRO EL REGISTRO"; ubíquelo en la lista.
- Si escribe el código de un registro activo, se abre su edición.
Ver también: Crear un producto.
<!-- REVISAR: confirmar en la BD que la vista de esta lista muestra solo registros desactivados, y sus columnas -->

## Qué contiene el menú TRANSA
Ruta: Menú > TRANSA.
El menú TRANSA reúne estas opciones (cada usuario ve las que su rol tenga permitidas):
- **DOCUMENTOS**: configura los documentos del sistema, sus causales y sus cuentas contables.
- **VENCIMIENTO**: pantalla **FECHA DE EXPIRACION**. Descarga, sube y procesa el archivo con las fechas de vencimiento de la bodega seleccionada.
- **ENDOSOS**: cambia un dato de un documento ya registrado, dejando constancia del valor anterior y del nuevo.
- **PRODUCCION**: registra órdenes de producción con sus insumos y resultados.
- **NOTAS**: registra y consulta las calificaciones de los alumnos.
- **BUILDER REPORT**: Constructor de Reportes. Arma un reporte eligiendo vista, columnas, agrupación, orden y filtros; guarda consultas para usarlas de nuevo y exporta a Excel.
Notas: la opción NOTAS de este menú es para calificaciones. No es una nota de crédito ni de débito: esas están en CXC y en CXP.
Ver también: Configurar documentos del sistema y causales; Registrar un endoso; Registrar calificaciones de un alumno; Crear un reporte con el Constructor de Reportes (Builder Report).

## Configurar documentos del sistema y causales
Ruta: Menú > TRANSA > DOCUMENTOS. La lista se llama **LISTA DE DOCUMENTOS**. Aquí no se crean ni se eliminan documentos: solo se configuran.
1. Seleccione el documento y presione **Editar**.
2. En **Datos del documento** complete **Tipo de Comprobante**, **Referencia 1**, **Referencia 2**, **Referencia 3** y **Descripcion**. Marque **Contabiliza** para que el documento aparezca en CONTABILIDAD > PROCESOS. **Nombre**, **Workflow** y **Afectar el Inventario** no se pueden cambiar.
3. En la pestaña **Causales** presione **Agregar**. En **Agregar causal** complete **Sucursal** y **Nombre** (obligatorios), **Bodega Origen**, **Bodega Destino** y **Es Principal**, y presione **Aceptar**.
4. Para quitar un causal, toque la fila, presione **Eliminar** y confirme.
5. Presione **Guardar** (en el teléfono, en la barra inferior). Los causales agregados o quitados se graban en ese momento.
6. Para sus cuentas contables, toque el causal ya guardado y abra la pestaña **Configuracion**. Elija **Concepto**, **D|C** (Debito o Credito), **Cuenta** y **Centro de Costo**, y presione **Agregar**. Esta tabla se graba al instante, sin **Guardar**. Para quitar una fila, tóquela, presione **Eliminar** y confirme.
Mensaje de validación: "Siempre el documento tiene que tener un Causal Principal."
Notas: si falta **Concepto**, **Cuenta** o el causal, o en **Agregar causal** falta **Sucursal** o **Nombre**, el botón no hace nada ni muestra aviso. Un causal recién agregado no carga configuración hasta presionar **Guardar**.
Ver también: Contabilizar documentos.

## Registrar calificaciones de un alumno
Ruta: Menú > TRANSA > NOTAS. La pantalla se llama **Notas**.
1. En **Filtrar por** elija **Grado**, **Año**, **Meses** y **Días** (**Meses** se habilita al elegir el año).
2. Con **Buscar** seleccione **Alumno**, **Colaborador** y **Materia**.
3. Elija **Calificación Cualitativa** y escriba **Calificación Cuantitativa**, que debe estar dentro del rango de esa calificación. **Referencia 1** y **Referencia 2** son opcionales.
4. Presione **Guardar** (en el teléfono, en la barra inferior). Si ya hay una nota con el mismo grado, alumno, colaborador, materia y fecha, se actualiza en lugar de crear otra.
Consultar: complete **Grado**, **Año**, **Meses**, **Días** y **Alumno**, y presione **Mostrar**. La tabla **Calificaciones** muestra las notas de esa fecha; **Colaborador** y **Materia** acotan el resultado.
Eliminar: con los mismos filtros, más **Colaborador** y **Materia**, presione **Eliminar** y confirme. Luego compruebe el resultado con **Mostrar**.
Certificado: con **Grado**, **Año** y **Alumno**, presione **Certificado**.
Mensajes de validación: "Debe seleccionar un Grado", "Debe seleccionar un año", "Debe seleccionar un mes", "Debe seleccionar el dia para aplicar", "Debe seleccionar un alumno" (al consultar o imprimir), "Debe seleccionar un Alumno" (al guardar o eliminar), "Debe seleccionar un Profesor", "Debe seleccionar una Materia", "Debe seleccionar un valor cualitativo" y "Debe especificar un valor cuantitativo".
Notas: al cambiar la calificación cualitativa se borra la cuantitativa. Si el número sale del rango, se avisa y se borra.

## Registrar un endoso
Ruta: Menú > TRANSA > ENDOSOS. La lista se llama **LISTA DE ENDOSOS**.
Un endoso cambia un dato de una factura, una compra o un activo fijo y guarda el valor anterior y el nuevo.
1. Presione **Nuevo**. Se abre **ENDOSO:#**.
2. En **Documento** revise **Fecha** (arranca en hoy) y **Estado** (al crear, solo REGISTRADO). Elija **Tipo de Transacción** y, con **Buscar**, el **Documento**.
3. En **Motivo y referencias** escriba **Comentario** (el motivo) y, si aplica, **Referencia 1**, **Referencia 2** y **Referencia 3**.
4. En **Valor a endosar** elija **Valor a Modificar**. Sus opciones dependen del tipo de documento; si no hay, dice "No hay datos disponibles". **Valor anterior** se carga solo; complete **Valor Nuevo**.
5. Presione **Guardar** (en el teléfono, en la barra inferior). El cambio aún no se aplica al documento.
6. Para aplicarlo, en la pantalla de edición cambie **Estado** a APLICADO y presione **Guardar**. El documento toma el valor nuevo.
Mensaje de validación: "Seleccionar un valor nuevo para endoso".
Para modificarlo, búsquelo por número o selecciónelo en la lista y presione **Editar**. Arriba tiene **Nuevo**, **Atras**, **Imprimir**, **Eliminar** y **Guardar**. **Eliminar** pide confirmar "Desea eliminar este Registro...".
Restricciones: un endoso APLICADO ya no se puede modificar ni eliminar. Tampoco se puede modificar si su ciclo contable está cerrado ("EL DOCUMENTO NO PUEDE ACTUALIZARCE, EL CICLO CONTABLE ESTA CERRADO").
<!-- REVISAR: con que Tipo de Transaccion se llega a un activo fijo en Buscar. -->
<!-- REVISAR: otros tipos con opciones configuradas dan error al cargar Valor anterior. -->

## Registrar una orden de producción (insumos y resultados)
Ruta: Menú > TRANSA > PRODUCCION. La lista se llama **LISTA DE ORDENES DE PRODUCCION**.
1. Presione **Nuevo**. Se abre **Agregar Orden De Produccion**.
2. En la pestaña **General** indique **Fecha** y **Moneda**. Opcional: **Solicitado Por** y **Elaborado Por** (con **Buscar**), **Referencia 1**, **Referencia 2**, **Referencia 3** y **Comentario**.
3. En la pestaña **Insumos** presione **Agregar**. Elija primero **Bodega Origen** (al cambiarla se limpia el producto). Con **Buscar** elija **Producto Origen** (lo que se consume) y **Producto Destino** (lo que se fabrica). Escriba **Cantidad** y presione **Salvar**.
4. En la pestaña **Resultados** presione **Agregar**. Elija **Bodega Destino**, **Producto Destino** y **Cantidad**, y presione **Salvar**. El costo sale de los insumos de ese producto; agregue primero los insumos.
5. Presione **Guardar** (en el teléfono, en la barra inferior).
Cada **Producto Destino** de los insumos debe estar en Resultados, y viceversa. **Monto Total** suma el costo de los insumos.
Mensajes de validación: "Ingrese la Fecha", "Debe ingresar al menos un insumo", "Debe ingresar al menos un producto resultante" y "Los Insumos no coinciden con los Resultados".
Quitar o cambiar una línea: márquela y presione **Eliminar** o **Editar**.
Para modificarla, selecciónela en la lista y presione **Editar**, o use **Buscar por número…**. Arriba tiene **Nuevo**, **Atras**, **Eliminar**, **Imprimir** y **Guardar**; adjuntos en **Mas** > **Archivos**.
El inventario se mueve al guardar en estado APLICADO: sale cada insumo de su **Bodega Origen** y entra cada resultado en su **Bodega Destino**.
<!-- REVISAR: confirmar en una prueba real el movimiento de inventario al aplicar -->

## Registrar el vencimiento de productos (fecha de expiración)
Ruta: Menú > TRANSA > VENCIMIENTO. La pantalla se llama **FECHA DE EXPIRACION**.
Las fechas se cambian con un archivo: se descarga, se corrige en el equipo, se sube y se procesa.
1. En **Bodega** elija la bodega (solo aparecen las asignadas a su usuario).
2. Presione **Descargar**. Se descarga el archivo expired_items.csv con los productos de esa bodega que ya tienen fecha de expiración.
3. Corrija en el archivo las columnas **Expiracion** y **Cantidad**. No cambie las demás columnas ni el nombre del archivo. Para varias fechas de un mismo producto, repita su línea con el mismo código en **Sistema**.
4. Presione **Subir Datos**. En la pestaña que se abre, suba el archivo corregido.
5. Vuelva a la pantalla y presione **Procesar**. Debe aparecer "ARCHIVO PROCESADO CORRECTAMENTE".
Importante:
- Si borra todas las líneas de un producto, se borran sus fechas en esa bodega.
- Un producto que no estaba en el archivo descargado no se agrega, aunque escriba su línea.
- **Descargar** reemplaza el archivo guardado. No lo presione entre **Subir Datos** y **Procesar**, o perderá sus cambios.
Mensajes:
- "Seleccione una bodega".
- "NO SE ENCONTRARON REGISTROS EXPIRADOS EN LA BODEGA": la bodega no tiene productos con fecha de expiración.
- "NO SE ENCONTRO EL ARCHIVO expired_items.csv": no hay archivo con ese nombre en la bodega.
- "EL ARCHIVO expired_items.csv NO TIENE EL FORMATO CORRECTO": alguna línea tiene columnas de más o de menos.
El separador de columnas del archivo depende de la configuración de su empresa.
<!-- REVISAR: de dónde salen las primeras fechas de expiración de un producto; formato de fecha aceptado al editar en Excel -->

## Cómo suben y bajan las fechas de vencimiento y lotes (compras, facturas y salidas)
Aplica en: compras, otras entradas, facturas, otras salidas y transferencias. posMe lo hace solo cuando el documento mueve el inventario; no tiene que hacer nada aparte.
Entradas (compras, otras entradas, etc.):
- La cantidad se suma a la fecha de vencimiento y al lote que trae la línea.
- Si la línea no trae fecha, se guarda como **sin fecha** (aparece como 1900-01-01). Esa fecha no genera avisos de vencimiento.
Facturas:
- La mercadería sale siempre de la fecha de vencimiento más antigua hacia la más nueva (primero sale lo que vence antes).
- Lo que está **sin fecha** (1900-01-01) sale primero.
Otras salidas (salida otras, transferencia de salida):
- Si la línea indica una fecha de vencimiento (y lote), se saca primero de esa fecha.
- Lo que falte se saca de la fecha más antigua.
Ver también: Fechas de vencimiento al anular una factura, en transferencias y con existencia negativa; Registrar el vencimiento de productos (fecha de expiración).

## Fechas de vencimiento al anular una factura, en transferencias y con existencia negativa
Al anular una factura:
- Las unidades regresan exactamente a las mismas fechas de vencimiento y lotes de donde salieron.
- Las facturas hechas antes de que posMe llevara este control regresan a **sin fecha** (1900-01-01).
En una transferencia:
- La bodega destino recibe las mismas fechas de vencimiento que salieron de la bodega de origen.
Si vende más de lo que hay registrado por fecha (existencia negativa):
- El faltante se resta de **sin fecha**, que puede quedar en negativo.
- Así, la suma de todas las fechas de un producto siempre cuadra con la existencia de la bodega.
Ver también: Cómo suben y bajan las fechas de vencimiento y lotes (compras, facturas y salidas); Anular una factura.

## Crear un reporte con el Constructor de Reportes (Builder Report)
Ruta: Menú > TRANSA > BUILDER REPORT. La pantalla tiene las pestañas **1. Vistas**, **2. Configurar** y **3. Mis consultas**.
1. En **1. Vistas** elija una vista; **Buscar vista** filtra la lista.
2. En **Mostrar** agregue campos con **Agregar columna...** o **Todas**. En cada columna puede cambiar **Título**, **Tipo** y **Alineación**, moverla o quitarla.
3. Para resumir, en **Agrupar / calcular** elija **Agrupar por este campo** en unas columnas y **Suma**, **Conteo**, **Promedio**, **Mínimo** o **Máximo** en las demás. Da una fila por grupo; no hay subtotales ni total general.
4. Opcional: **Agregar orden** y **Agregar filtro**. Un filtro sin valor no se aplica. Puede filtrar el mismo campo más de una vez.
5. Presione **Generar**. Vea el **Resultado**; cambie **Filas por página** o avance con las flechas.
Listas: **Mostrar**, **Ordenar** y **Filtrar** tienen su propia barra de desplazamiento. Los combos de **Mostrar** y **Ordenar** no repiten los campos ya agregados (salvo los que llevan un cálculo, como Suma); al quitar uno vuelve a aparecer.
Teléfono: el resultado se ve en tarjetas y **Generar** queda en la barra inferior.
Ver también: Vistas, datos y límites del Constructor de Reportes; Filtrar por fechas que se calculan solas en el Constructor de Reportes; Abrir el resultado del Constructor de Reportes en una nueva página; Guardar una consulta de reporte para usarla de nuevo.
<!-- REVISAR: confirmar el rótulo del menú en pantalla -->

## Vistas, datos y límites del Constructor de Reportes
Ruta: Menú > TRANSA > BUILDER REPORT.
Vistas: aparecen las registradas por el administrador para su empresa y el tipo de negocio (flavor) de esta, siempre que usted tenga permitido su menú de origen. Por ejemplo, **Ventas por cliente** incluye solo facturas aplicadas y exige acceso a Facturación.
Datos: según el permiso de su rol ve toda la empresa, su sucursal o solo lo que usted creó.
Límites, según la configuración de su empresa (valores sugeridos): 100 filas por página, 5,000 filas en pantalla y 30 segundos por consulta.
Mensajes:
- "Agregue al menos una columna en "Mostrar"."
- "Al agrupar, la columna "..." debe agruparse o llevar un cálculo."
- "La consulta tardo demasiado y fue cancelada. Reduzca el rango de fechas o agregue filtros."
- "No tiene vistas disponibles para reportes."
Notas: tras asignarle el permiso, el usuario debe cerrar sesión y volver a entrar.
Ver también: Crear un reporte con el Constructor de Reportes (Builder Report).

## Filtrar por fechas que se calculan solas en el Constructor de Reportes (inicio del mes, hoy)
Ruta: Menú > TRANSA > BUILDER REPORT, pestaña **2. Configurar**, bloque **Filtrar**.
En un filtro de un campo de fecha, cada fecha tiene un combo para elegir cómo se toma:
1. **Fecha manual**: escriba o elija la fecha en el calendario. Queda fija.
2. Una fecha que se calcula cada vez que se ejecuta el reporte, según el día de hoy:
   - **Desde**: **Inicio del día**, **Inicio del mes** o **Inicio del año**.
   - **Hasta**: **Fin del día**, **Día de hoy**, **Fin del mes** o **Fin del año**.
   - En los demás tipos de filtro (**Valor**) se ofrecen según la condición elegida.
Ejemplo "Ventas del mes": filtre la fecha con **Entre**, **Desde** = **Inicio del mes** y **Hasta** = **Fin del mes**. Al guardarla, cada mes muestra solo las ventas de ese mes sin cambiar nada.
Las fechas calculadas se respetan igual al **Generar**, al **Exportar a Excel**, en **Abrir en nueva página** y en las tarjetas de los dashboards.
Notas: puede filtrar el mismo campo más de una vez (por ejemplo, una condición "mayor o igual" y otra "menor o igual"). **Fin del día** y **Día de hoy** dan el mismo resultado.
Ver también: Crear un reporte con el Constructor de Reportes (Builder Report).

## Abrir el resultado del Constructor de Reportes en una nueva página
Ruta: Menú > TRANSA > BUILDER REPORT, pestaña **2. Configurar**.
1. Configure el reporte o abra una consulta guardada.
2. Presione **Abrir en nueva página**. Se abre otra pestaña del navegador con solo el **Resultado**, a todo el ancho de la pantalla.
3. Use **Filas por página** y las flechas **Anterior** y **Siguiente** igual que en el constructor.
Se usan las columnas, el orden y los filtros que hay en pantalla en ese momento, aunque no estén guardados.
Restricciones: el botón se habilita cuando la configuración está completa (las mismas reglas que **Generar**).
Mensajes:
- "No hay datos para los criterios seleccionados."
- "No se recibió la configuración del reporte. Vuelva a abrirlo desde el constructor.": vuelva a presionar el botón desde el constructor.
- Si aparece un error, presione **Reintentar**.
Ver también: Crear un reporte con el Constructor de Reportes (Builder Report).

## Guardar una consulta de reporte para usarla de nuevo
Ruta: Menú > TRANSA > BUILDER REPORT, pestaña **2. Configurar**.
1. Configure el reporte (columnas, agrupación, orden y filtros).
2. Presione **Guardar como consulta recurrente**. Se abre la ventana **Guardar consulta**.
3. Escriba **Nombre de la consulta** (obligatorio).
4. Elija **Visibilidad**: **Solo para mí** o **Para todos los usuarios** (esta opción solo la ven los administradores de compañía).
5. Opcional: **Tipo de vista** (**Gráfico** o **Reporte**), **Dashboard** donde se mostrará y **Orden**. Con **— Ninguno —** en **Dashboard** la consulta no aparece en ningún dashboard.
6. Presione **Guardar**. Aparece "Consulta guardada." y queda en **3. Mis consultas**. **Cancelar** cierra la ventana sin guardar.
Un filtro sin valor se guarda y se llena al usar la consulta; mientras esté vacío no se aplica.
Usar una consulta guardada:
1. En **3. Mis consultas** haga clic en su nombre. Se abre en modo **Consulta**, con el resumen de lo que muestra, y solo se pueden cambiar los valores de los filtros.
2. Presione **Generar** o **Exportar a Excel**. La consulta no se ejecuta sola al abrirla.
Los valores que cambie en modo **Consulta** aplican a esa ejecución y no se guardan. Para conservarlos presione **Editar configuración** y luego **Guardar como consulta recurrente**.
Restricciones: en **3. Mis consultas** cada usuario ve solo las consultas que creó.
Mensajes:
- "Escriba un nombre para guardar la consulta."
- "Ya tiene una consulta con ese nombre."
- "El filtro "..." necesita los dos valores de "Entre"." (al generar con un solo extremo lleno)
Ver también: Compartir una consulta de reporte con todos los usuarios; Mostrar una consulta de reporte como tarjeta en un dashboard.

## Compartir una consulta de reporte con todos los usuarios
Ruta: Menú > TRANSA > BUILDER REPORT > **Guardar como consulta recurrente** > ventana **Guardar consulta**.
1. En **Visibilidad** elija **Para todos los usuarios**.
2. Elija el **Dashboard** donde se mostrará y configure la tarjeta.
3. Presione **Guardar**. En **3. Mis consultas** la consulta lleva la marca **Compartida**.
Qué ven los demás: una consulta compartida aparece como tarjeta en el dashboard elegido para todos los usuarios de la empresa, con los datos de toda la compañía. No aparece en su **3. Mis consultas** y no la pueden modificar ni eliminar.
Una consulta **Solo para mí** solo la ve quien la creó, también en los dashboards.
Restricciones: solo un usuario con un rol marcado como **Administrador de compañía** ve la opción **Para todos los usuarios**. Si otro usuario modifica una consulta que estaba compartida, se le avisa: "Esta consulta estaba compartida; solo un administrador puede compartirla, al guardar quedará solo para usted."
Mensaje: "Solo un administrador de la compania puede compartir consultas con todos."
Ver también: Marcar un rol como administrador de compañía; Ver las tarjetas de reportes en el dashboard.

## Mostrar una consulta de reporte como tarjeta en un dashboard (gráfico, tabla o indicador)
Ruta: Menú > TRANSA > BUILDER REPORT > **Guardar como consulta recurrente** > ventana **Guardar consulta**.
1. En **Dashboard** elija **Dashboard principal** o el dashboard de productos. Aparece **Presentación en el dashboard**.
2. **Orden**: número de posición entre las tarjetas (0 o mayor; las de menor número van primero).
3. **Tipo de tarjeta**: **Gráfico**, **Tabla** o **Indicador**. **Ancho**: **20%**, **50%** o **100%**.
4. **Título**: si lo deja vacío se usa el nombre de la consulta.
5. Si es **Gráfico**: **Tipo de gráfico** (Barras, Circular, Columna o Línea), **Campo etiqueta**, **Campos valor** (uno o varios) y **Campo serie (opcional)**.
6. Si es **Indicador**: **Campo valor principal** y **Formato** (**Número** o **Moneda**).
7. Presione **Guardar**.
Los campos salen de las columnas de **Mostrar**, incluidas las de **Suma** o **Conteo**. Si quita una columna usada por la tarjeta, se limpia y se avisa: "Se quitó una columna usada en la presentación del dashboard (...). Revísela al guardar."
Mensajes: "Seleccione el tipo de tarjeta.", "Seleccione el ancho de la tarjeta.", "Seleccione el tipo de gráfico.", "Seleccione el campo etiqueta del gráfico.", "Seleccione al menos un campo valor del gráfico.", "Seleccione el campo valor principal del indicador."
Notas: cada consulta se muestra en un solo dashboard. Para verla en otro, use **Duplicar** y elija el otro dashboard en la copia.
<!-- REVISAR: nombres exactos de los tipos de gráfico y del dashboard de productos en los catálogos de la BD -->

## Modificar, duplicar o eliminar una consulta de reporte guardada
Ruta: Menú > TRANSA > BUILDER REPORT, pestaña **3. Mis consultas**. La lista muestra **Nombre**, **Vista**, **Modificada** y **Acciones**.
Solo aparecen las consultas que usted creó. Bajo el nombre se ven marcas: **Compartida**, el tipo de vista y el dashboard con su orden. Las consultas compartidas por otros usuarios no aparecen aquí; solo se ven en los dashboards.
Modificar:
1. Presione **Editar** en la fila. Desde una consulta abierta, use **Editar configuración**.
2. Cambie lo que necesite y presione **Guardar como consulta recurrente**; revise la ventana **Guardar consulta** y presione **Guardar**. Se actualiza la misma consulta; no se crea otra.
Duplicar: presione **Duplicar**. Se crea una copia llamada "Copia de" más el nombre original, **Solo para mí**, con el mismo dashboard, y se abre para editarla. Úsela para mostrar la consulta en otro dashboard.
Eliminar: presione **Eliminar** y confirme "¿Desea eliminar la consulta "..."?". Aparece "Consulta eliminada.". No se puede recuperar desde la pantalla.
Notas: si tiene cambios sin guardar, al abrir otra consulta se le avisa: "Tiene cambios sin guardar que se perderán. ¿Desea continuar?".
Si un campo ya no está disponible, se quita de la consulta y se muestra un aviso.
Mensaje: "La consulta solicitada no existe o no esta disponible.": la consulta se eliminó o usted ya no tiene acceso a su vista.
Restricciones: crear, duplicar, modificar y eliminar dependen de los permisos de su rol.
Ver también: Guardar una consulta de reporte para usarla de nuevo.

## Exportar a Excel un reporte del Constructor de Reportes
Ruta: Menú > TRANSA > BUILDER REPORT, pestaña **2. Configurar**.
1. Configure el reporte o abra una consulta guardada.
2. Presione **Exportar a Excel**. Se descarga un archivo .xlsx con el nombre de la vista y aparece "Archivo generado.".
El archivo trae todas las filas que cumplen los filtros, no solo la página en pantalla, con los títulos de sus columnas.
Se exporta la configuración que hay en la pantalla en ese momento, aunque no haya presionado **Generar**. Exportar no cambia el **Resultado** que se ve.
Límite: según la configuración de su empresa (valor sugerido: 50,000 filas). Si el resultado lo supera, el archivo se corta y aparece "El archivo se limitó al máximo de filas permitido."; su última fila dice "Resultado limitado a" y el máximo de filas.
Notas: un texto que empieza con = + - @ se muestra en Excel con un apóstrofo inicial. Es normal.
Mensaje: "La consulta tardo demasiado y fue cancelada. Reduzca el rango de fechas o agregue filtros."
Ver también: Crear un reporte con el Constructor de Reportes (Builder Report).

## Ver las tarjetas de reportes en el dashboard
Ruta: Dashboard principal o dashboard de inventario (productos).
Las consultas del Constructor de Reportes guardadas con un **Dashboard** aparecen como tarjetas AL FINAL de la información habitual del dashboard (después de los paneles que ya existen), en el **Orden** configurado.
Tipos de tarjeta:
- **Indicador**: el título y un número grande con formato 1,000.00.
- **Gráfico**: el gráfico elegido, con los valores en formato 1,000.00.
- **Tabla**: las primeras 10 filas del resultado.
Ancho: en computadora cada tarjeta usa su ancho (20%, 50% o 100%); en tablet las de 20% se ven al 50%; en teléfono todas se ven a lo ancho.
Quién ve cada tarjeta:
- Consulta compartida (**Para todos los usuarios**): la ven todos los usuarios, con los datos de toda la compañía.
- Consulta **Solo para mí**: solo la ve quien la creó, con los datos que su rol le permite ver.
Las fechas calculadas (por ejemplo **Inicio del mes**) se calculan cada vez que se abre el dashboard.
Notas: mientras carga, cada tarjeta muestra "Cargando...". Si una tarjeta falla, solo esa muestra el aviso (por ejemplo "No se pudieron cargar los datos."); las demás y el resto del dashboard siguen normales. Si no hay datos se ve "Sin datos para mostrar.". Si no hay tarjetas, el dashboard se ve igual que siempre.
Ver también: Mostrar una consulta de reporte como tarjeta en un dashboard (gráfico, tabla o indicador); Compartir una consulta de reporte con todos los usuarios.
<!-- REVISAR: ruta de menú exacta del dashboard de inventario (app_inventory_dashboards) -->

## Registrar una compra de mercadería
Ruta: Menú > INVENTARIO > COMPRA.
1. Presione **Nuevo**, seleccione el proveedor, la bodega y la fecha.
2. Agregue los productos con su cantidad y costo. Cada producto agregado aparece en la primera fila del detalle.
3. Guarde y aplique la compra para que aumente el inventario.
Guardar sin recargar: al presionar **Guardar** la compra se guarda sin salir de la pantalla y sin límite de líneas en el detalle. Si era nueva, la pantalla pasa a edición con el número asignado y aparecen **Eliminar**, **Imprimir**, la pestaña **Archivos** y la importación. Al abrir una compra desde la lista se usa esta misma pantalla. El botón **Nuevo** limpia la pantalla para registrar otra compra. Los combos Estado, Bodega, Moneda y Causal usan la lista normal del navegador. <!-- REVISAR -->
Pantalla: la información está en tarjetas de color: **Documento**, **Proveedor**, **Resumen** y **Detalle**. El total se muestra con fondo de color y las filas del detalle se ven alternadas para leerlas mejor.
Resumen siempre visible: en computadora o laptop, al bajar en la pantalla el **Resumen** (Sub total, Descuento, IVA, ISC y Total) queda fijo como una franja en la parte de arriba. En el teléfono los totales siguen en la barra de abajo, como siempre.
% de utilidad en el detalle (ingreso de inventario nuevo y al editar): debajo del **Precio** de cada línea hay un campo % de utilidad sobre el costo de la línea. Escriba el precio y el % se calcula solo, o escriba el % y, al terminar, la línea se recalcula como si hubiera cambiado el precio. Al cambiar el costo o el precio, el % se actualiza. Sin costo, el % queda bloqueado.
Ventana **Mas informacion** de cada línea: **Precio por mayor** y **Precio especial** tienen debajo su campo %, que funciona igual pero usa el costo del producto.
Ver también: Importar el detalle de una compra desde un archivo CSV; Errores y códigos repetidos al importar una compra.

## Importar el detalle de una compra desde un archivo CSV
Ruta: Menú > INVENTARIO > COMPRA, abra una compra ya guardada (la importación se hace al editar, no en la compra nueva).
1. Al guardar una compra nueva, en la pestaña **Archivos** queda una plantilla llamada ejemplo_(fecha).csv. Descárguela y llénela con las columnas: Codigo, Nombre, Cantidad, Costo, Precio, Lote, Vencimiento, IVA, ISC, Categoria (el separador de columnas depende de la configuración de su empresa).
2. En la pestaña **Archivos** suba su archivo .csv.
3. En la tarjeta **Detalle**, elija el archivo en la lista que está junto al botón **Importar**. La lista muestra los archivos .csv subidos en **Archivos**, del más nuevo al más antiguo, con su fecha. Si acaba de subir uno y no aparece, pulse el botón de actualizar que está a la derecha de la lista.
4. Presione **Importar** (o **Guardar**).
5. El sistema primero revisa el archivo. Si está bien, lo importa por lotes de 200 filas y muestra la ventana **Importando archivo** con una barra de avance.
6. Al terminar, la compra se guarda sola con el detalle importado y el detalle se muestra en la misma pantalla, sin recargar.
Notas: no cierre ni recargue la página mientras avanza la barra, sobre todo con archivos grandes (más de 1000 líneas). Si el código de una fila ya existe en el inventario, se usa ese producto. Si elige otro archivo, debe importar de nuevo.
Ver también: Errores y códigos repetidos al importar una compra; Registrar una compra de mercadería.

## Errores y códigos repetidos al importar una compra
Ruta: Menú > INVENTARIO > COMPRA > botón **Importar** del detalle.
Antes de importar, el sistema revisa el archivo .csv. Si encuentra errores, muestra la fila de cada error y no importa nada. Se revisa:
- Que estén todas las columnas de la plantilla.
- Filas sin código ni nombre.
- Cantidad, Costo, Precio, IVA o ISC que no sean números o que sean negativos.
- Fechas de Vencimiento inválidas. Formatos aceptados: AAAA-MM-DD, AAAA/MM/DD, DD/MM/AAAA y DD-MM-AAAA.
Corrija el archivo, súbalo otra vez en **Archivos** y presione **Importar**.
Códigos repetidos: si un mismo código aparece varias veces en el archivo, se abre una ventana con la lista de códigos repetidos, su nombre y las filas donde aparecen. Elija:
- **Omitir repetidos**: solo se importa la primera fila de cada código.
- **Generar codigo nuevo**: la primera fila conserva el código; las demás se crean como productos nuevos con código automático del sistema.
- **Cancelar**: no se importa nada.
Notas: un código que ya existe en el inventario no cuenta como repetido; se usa ese producto. Si la importación se detiene por un error, el aviso indica la fila; al importar de nuevo se reemplaza todo el detalle.
Ver también: Importar el detalle de una compra desde un archivo CSV.

## Qué contiene el menú ADM TALLER
Ruta: Menú > ADM TALLER.
- **TALLER**: órdenes de taller o de trabajo.
- **PEDIDOS**: pedidos de piezas o productos para un cliente.
- **ZONA DE CLIENTE**: registros de equipos de clientes en la zona de cliente.
- **GARANTIA**: garantías.
- **DEV. COMPRA**: devoluciones de compra a proveedores.
- **ORD. COMPRA**: órdenes de compra.
Las listas de TALLER, PEDIDOS y ZONA DE CLIENTE tienen **Vistas**, **Editar**, **Eliminar** y **Nuevo**; PEDIDOS tiene además **Imprimir**. Seleccione la fila antes de presionar **Editar**, **Eliminar** o **Imprimir**; si no lo hace aparece "Seleccionar el Registro...".
Buscar en la lista: escriba en **Buscar por número…** y presione la lupa o Enter; si encuentra el número, abre el registro.
Notas: en el teléfono **Guardar** está en la barra inferior y **Buscar** abre la búsqueda en una ventana dentro de la misma pantalla. Lo que ve cada usuario depende de los permisos de su rol. Según la configuración de su empresa, el menú y los campos pueden tener otros nombres.
Ver también: Registrar una orden de taller, Registrar un pedido, Registrar una zona de cliente.

## Registrar una orden de taller
Ruta: Menú > ADM TALLER > TALLER. La lista se llama **LISTA DE TALLER**.
1. Presione **Nuevo**.
2. En **Informacion**, tarjeta **Documento**: revise **Fecha** y hora (arrancan en la actual), **Sucursal** y **Estado**. Al crear solo se ofrece el estado inicial.
3. En **Personas y factura** elija con **Buscar** **Cliente**, **Tecnico** y, si aplica, **Factura** (**Limpiar** borra lo elegido).
4. En **Datos del registro** complete **Estado del equipo**, **Articulo**, **Desc. otros**, **Marca**, **Modelo**, **Serie** y **Accesorios**.
5. En **Detalle** complete **Moneda**, **Problema**, **Nota**, **Contraseña**, **Solucion** y **Monto**.
6. Opcional: en **Referencias** escriba la **Descripción**, elija la **Situación** y presione **Agregar**; en **Datos** indique **Fecha de siguiente orden** y **Activo Fijo**; en **Archivos** adjunte documentos.
7. Presione **Guardar**.
Mensajes de validación: "Establecer Fecha al Documento", "Seleccionar cliente" y "Seleccionar tecnico". Según la configuración de su empresa pueden pedirse otros campos.
Para modificarla, selecciónela en la lista y presione **Editar**. Arriba tiene **Nuevo**, **Atras**, **Eliminar**, **Imprimir E.**, **Imprimir S.**, **Opciones** (**Imprimir Sticker** y **Crear orden**) y **Guardar**.
Crear orden: indique antes **Fecha de siguiente orden**, abra **Opciones** > **Crear orden**, revise **Problema** y **Nota** y acepte. La nueva orden queda en esa fecha, con estado inicial y monto 0.
Notas: al guardar se envía un WhatsApp al cliente según el **Estado del equipo**; sale en pocos minutos (cola de avisos). Si no, la orden igual se guarda y se avisa.
Ver también: Sincronizar las órdenes de taller con Google Calendar.
<!-- REVISAR: el aviso de WhatsApp no enviado dice "Pedido" y un nombre tecnico -->

## Sincronizar las órdenes de taller con Google Calendar (agenda de citas y visitas)
Ruta: Menú > ADM TALLER > TALLER.
Según la configuración de su empresa, posMe pasa las órdenes de taller a un calendario de Google Calendar. La activa y configura el equipo de soporte de posMe; si no está activa, no se toca ningún calendario.
1. Al guardar una orden nueva se crea un evento en la **Fecha** y hora de la orden. Si indicó **Fecha de siguiente orden**, se crea otro evento para esa visita.
2. Los eventos se titulan "Orden <número> - <cliente>" y "Visita: Orden <número> - <cliente>". La descripción lleva el cliente, el número de orden, el **Problema** y la **Nota**.
3. Al editar y presionar **Guardar**: si cambia la **Fecha**, la **Fecha de siguiente orden**, el **Problema**, la **Nota** o el **Cliente**, los eventos se actualizan. Si agrega la fecha de siguiente orden se crea su evento; si la quita, se elimina. Si la orden no tenía evento (se creó antes de activar Google Calendar), se crea.
4. Al eliminar la orden con **Eliminar**, se borran sus eventos del calendario.
5. Con **Opciones** > **Crear orden** se borra el evento de visita de la orden original y se crea el evento de la orden nueva.
Notas: cada evento dura 60 minutos, salvo que su empresa tenga configurada otra duración. Una hora 00:00 se agenda a esa hora, no como evento de todo el día. Si el estado de la orden solo permite cambiar el estado, el calendario no se actualiza.
Si Google Calendar falla (credenciales o sin internet), la orden se guarda igual y aparece "Orden guardada; no se sincronizó con Google Calendar: ..." con el motivo. Avise al equipo de soporte de posMe.
Ver también: Registrar una orden de taller, Ver el calendario de programación.

## Registrar un pedido
Ruta: Menú > ADM TALLER > PEDIDOS. La lista se llama **LISTA DE PEDIDOS**.
1. Presione **Nuevo**.
2. En **Informacion**, tarjeta **Documento**: **Fecha pedido** y **Fecha bodega** (abren vacías y son opcionales), **Sucursal** y **Status de pedido**.
3. En **Factura y personas** elija con **Buscar** **Factura**, **Cliente** y **Tecnico** (**Limpiar** borra lo elegido). Al elegir la factura, el cliente se llena solo; puede cambiarlo.
4. En **Producto** complete **Informacion adicional**, **Marca**, **Modelo** y **Numero de parte**.
5. En **Precio y envio** complete **Moneda**, **Precio de venta**, **Pieza**, **Otros**, **Envio**, **Tracking** y **Precio de compra**. Según la configuración de su empresa también puede ver **Estado** o no ver **Precio de compra**.
6. Opcional: en **Archivos** adjunte documentos.
7. Presione **Guardar** (en el teléfono, en la barra inferior).
Mensajes de validación: "El monto no puede ser 0", "Seleccionar cliente" y "Seleccionar tecnico". Si falta la factura aparece "Escribir una nota" al crear y "Seleccionar factura" al modificar; según la configuración de su empresa la factura puede no ser obligatoria.
Para modificarlo, selecciónelo en la lista y presione **Editar**. Arriba tiene **Nuevo**, **Atras**, **Eliminar**, **Imprimir** y **Guardar**.
Notas: según la configuración de su empresa, al guardar cambios se puede enviar un WhatsApp al cliente; si no se envía, el pedido igual se guarda y se avisa en pantalla.
<!-- REVISAR: "Escribir una nota" pide en realidad la Factura; confirmar si se unifica el mensaje -->
<!-- REVISAR: una fecha vacia se guarda como 1900-01-01; confirmar como se ve en lista e impresion -->
<!-- REVISAR: las pestanas Referencias y Comentario aparecen vacias en esta pantalla -->

## Registrar una zona de cliente
Ruta: Menú > ADM TALLER > ZONA DE CLIENTE. La lista se llama **LIST ZONA DE CLIENTE**.
1. Presione **Nuevo**.
2. En **Informacion**, tarjeta **Documento**: revise **Fecha** (arranca en hoy), **Sucursal** y **Estado**. Al crear solo se ofrece el estado inicial.
3. En **Personas** elija con **Buscar** **Cliente** y **Tecnico** (**Limpiar** borra lo elegido).
4. En **Datos del registro** complete **Numero**, **Estado del equipo**, **Articulo**, **Marca**, **Modelo**, **Serie**, **Accesorios**, **Tipo** y **Cotizacion**; con **Buscar** elija **Factura** si aplica.
5. En **Detalle** complete **Moneda**, **Problema**, **Nota**, **Contraseña**, **Solucion** y **Monto**.
6. Opcional: en **Referencias** escriba la **Descripción**, elija la **Situación** y presione **Agregar**; en **Archivos** adjunte documentos.
7. Presione **Guardar** (en el teléfono, en la barra inferior).
Mensajes de validación: "Establecer Fecha al Documento" y "Seleccionar cliente". Al modificar también se exige el técnico: "Seleccionar tecnico". Según la configuración de su empresa pueden pedirse otros campos, y los nombres y campos visibles pueden cambiar.
Para modificarla, selecciónela en la lista y presione **Editar**. Arriba tiene **Nuevo**, **Atras**, **Eliminar**, **Auditoria**, **Imprimir E.**, **Imprimir S.** y **Guardar**. **Auditoria** muestra el historial de cambios: fecha, usuario, campo, valor anterior y valor nuevo.
<!-- REVISAR: para que usa el negocio la zona de cliente; la pantalla se basa en la de taller -->
<!-- REVISAR: Tecnico es opcional al crear y obligatorio al modificar; confirmar si es intencional -->
<!-- REVISAR: la pestana Comentario aparece vacia en esta pantalla -->

## Registrar una garantía
Ruta: Menú > ADM TALLER > GARANTIA. La lista se llama **LISTA DE GARANTIAS**.
1. Presione **Nuevo**.
2. En la tarjeta **Documento** indique **Fecha**, **Sucursal** y **Status de Garantia**. Según la configuración de su empresa también ve **Aplicado**, **Cambio** y **Estado**.
3. En **Personas y factura** elija con **Buscar** el **Cliente**, el **Tecnico** y la **Factura** (**Limpiar** borra lo elegido). Elegir la factura no llena el cliente.
4. En **Articulo** complete **Articulo**, **Sello**, **Modelo** y **Serie**.
5. En **Detalle de la garantia** complete **Deja cargador**, **Problema** y **Solucion**. Según la configuración también ve **Moneda** y **Monto**.
6. Presione **Guardar** (en el teléfono, en la barra inferior). La garantía queda abierta en edición.
Mensajes de validación: "Establecer Fecha al Documento", "Seleccionar factura", "Seleccionar cliente" y "Seleccionar tecnico".
Para modificarla: seleccione la fila y presione **Editar**, o escriba en **Buscar por número…** y presione la lupa. Arriba tiene **Nuevo**, **Atras**, **Eliminar**, **Imprimir**, **Imprimir S.**, **Imprimir Sticker** y **Guardar**. En edición, el encabezado dice **INGRESO** y **Articulo** se llama **Producto**. La pestaña **Archivos** abre los archivos del documento.
Notas: según la configuración, al guardar se envía un WhatsApp al cliente (sale en pocos minutos). Si aparece "Garantia guardado correctamente, WhatsApp no enviado...", la garantía sí se guardó. Con el ciclo contable cerrado no se puede crear, modificar ni eliminar.
<!-- REVISAR: Eliminar parece rechazar los estados marcados como eliminables (condición invertida) -->
<!-- REVISAR: al crear con Articulo "Otros" y WhatsApp activo puede fallar el texto del mensaje -->
Ver también: Registrar una orden de compra.

## Registrar una devolución de compra a proveedor
Ruta: Menú > ADM TALLER > DEV. COMPRA. La lista se llama **DEVOLUCION DE COMPRA**.
1. Presione **Nuevo**.
2. En **Datos del documento** indique **Fecha** y elija con **Buscar** el **Proveedor** (**Limpiar** lo borra).
3. En **Estado y bodega** revise **Estado** y **Bodega**: vienen con una opción ya elegida.
4. Opcional: pestaña **Referencias** (**Referencia1**, **Referencia2** y **Referencia3**) y pestaña **Comentario** (**Nota**).
5. En la tarjeta **Detalle** presione **Agregar**, elija el producto y escriba la **Cantidad**. Repita por cada producto.
6. Para quitar un producto, marque su casilla (en el teléfono, **Quitar**) y presione **Eliminar** de esa tarjeta.
7. El botón para terminar es **Guardar** (en el teléfono, en la barra inferior).
Mensajes de validación: "Seleccione un proveedor" (también al presionar **Agregar** sin proveedor), "Establecer Estado", "Escriba la Fecha del Documento", "La cantidad de cada producto debe ser mayor que 0" y "El Item ya esta agregado".
Para modificarla: seleccione la fila y presione **Editar**, o use **Buscar por número…** y la lupa. Arriba tiene **Atras**, **Eliminar**, **Imprimir** y **Guardar**. Lo que puede cambiar o eliminar depende del estado.
Notas: al pasar de REGISTRADA a APLICADA, los productos salen del inventario de la **Bodega**. Si la cantidad supera la existencia: "La cantidad de ... es mayor que la disponible en bodega". Con el ciclo contable cerrado no se puede modificar.
Ver también: Registrar una orden de compra.

## Registrar una orden de compra
Ruta: Menú > ADM TALLER > ORD. COMPRA. La lista se llama **ORDEN DE COMPRA**.
1. Presione **Nuevo**.
2. En **Datos del documento** indique **Fecha** y elija con **Buscar** el **Proveedor** (**Limpiar** lo borra).
3. En la tarjeta **Estado** revise **Estado**: viene con una opción ya elegida.
4. Opcional: pestaña **Referencias** (**Referencia1**, **Referencia2** y **Referencia3**) y pestaña **Comentario** (**Nota**).
5. En la tarjeta **Detalle** presione **Agregar**, elija el producto y escriba la **Cantidad**. La búsqueda usa el proveedor elegido. Repita por cada producto.
6. Para quitar un producto, marque su casilla (en el teléfono, **Quitar**) y presione **Eliminar** de esa tarjeta.
7. Presione **Guardar** (en el teléfono, en la barra inferior). La orden queda abierta en edición.
Mensajes de validación: "Seleccione un proveedor" (también al presionar **Agregar** sin proveedor), "Establecer Estado", "Escriba la Fecha del Documento" y "El Item ya esta agregado". Al guardar en edición, sin productos: "Agregar el Detalle del Documento".
Para modificarla: seleccione la fila y presione **Editar**, o escriba en **Buscar por número…** y presione la lupa. Arriba tiene **Atras**, **Eliminar**, **Imprimir** y **Guardar**. **Eliminar** pide confirmar "Desea eliminar este Registro...". La pestaña **Archivos** abre los archivos del documento. Lo que puede cambiar o eliminar depende del estado.
Notas: la orden de compra no mueve el inventario.
Aviso: en edición aparecen **Archivo a importar** y **Importar**, pero hoy ese botón no realiza ninguna acción.
<!-- REVISAR: nombres de los estados; Importar no tiene acción en la pantalla -->
Ver también: Registrar una compra de mercadería, Registrar una devolución de compra a proveedor.

## Qué contiene el menú CXC
Ruta: Menú > CXC. Aquí se administran los clientes y sus créditos.
- **DOCUMENTOS**: consultar o ajustar los documentos de crédito de los clientes.
- **BURO CREDITO**: consultar el récord de crédito de una persona.
- **LINEA D. CREDITO**: catálogo de líneas de crédito.
- **NOTA D. CREDITO**: al aplicarla suma el monto al saldo del cliente.
- **NOTA D. DEBITO**: al aplicarla resta el monto del saldo del cliente.
- **CLIENTES**: catálogo de clientes.
- **IMPORTACION DE CLIENTES**: crear muchos clientes de una vez desde un archivo Excel.
- **PROCESOS**: pantalla **Procesos CxC**. En **Subir carga SIN Riesgo**, **Aceptar** ejecuta la carga en una pestaña nueva.
- **REPORTES**: reportes de cuentas por cobrar.
- **CAMPAÑAS WHATSAPP**: enviar promociones o recordatorios de cobro por WhatsApp a muchos clientes.
Lo que ve cada usuario depende de los permisos de su rol.
Notas: en el teléfono el botón **Guardar** está en la barra inferior, y los botones **Buscar** y **Agregar** de los formularios abren una ventana dentro de la misma pantalla. Los montos se muestran con formato 1,500.25.
Ver también: Crear un cliente; Importar clientes desde Excel (importación de clientes); Crear una línea de crédito; Consultar o ajustar documentos de crédito de un cliente; Consultar el buró de crédito de un cliente; Campañas de WhatsApp: enviar promociones o recordatorios de cobro masivos a clientes.
<!-- REVISAR: en DOCUMENTOS, CLIENTES y LINEA D. CREDITO la caja de busqueda de la lista no tiene accion programada; no se documenta como funcional -->

## Consultar o ajustar documentos de crédito de un cliente
Ruta: Menú > CXC > DOCUMENTOS. La lista se llama **LISTA DE DOCUMENTOS** y solo tiene **Vistas** y **Editar**: aquí no se crean ni eliminan documentos.
1. Seleccione la fila y presione **Editar** (sin selección aparece "Seleccionar el Registro...").
2. Pestaña **ENTIDAD**: datos del cliente, **Balance US$** y, en **DETALLES DE LINEA DE CREDITO**, el **Balance** de cada línea.
3. Pestaña **Documento**: **Numero** y **Monto Inicial** no se editan. Puede cambiar **Saldo**, **Estado** y **Fecha**. En **Entidades relacionadas** use **Agregar** o marque la fila y use **Editar** o **Eliminar**; **Mostrar** elige las columnas visibles. En la ventana de la entidad complete los datos y presione **Aceptar**.
4. Pestaña **Amortizacion**: en cada cuota puede cambiar **Fecha**, **Remanente**, **Dias Atrazados**, **Nota**, **Estado** y **Abono al Capital**.
5. Presione **Guardar** (en el teléfono, en la barra inferior).
Mensaje de validación: "Ingresar Balance".
Notas:
- Los valores se guardan tal como los escribe: no registran un abono ni recalculan las demás cuotas. Para registrar un pago use la sección de abonos.
- Si el balance del cliente o de una línea supera su límite, se guarda igual al límite.
- El cambio de **Moneda** no se guarda.
- Lo agregado, cambiado o eliminado en **Entidades relacionadas** se aplica al presionar **Guardar**.
Ver también: Registrar un abono de un cliente; Abono al capital.
<!-- REVISAR: la validacion "Escribir Saldo" revisa un campo que no existe en la pantalla, nunca se dispara. El filtro de fecha y Buscar de la lista no tienen accion programada. Falta confirmar desde que operaciones se crean los documentos -->

## Consultar el buró de crédito de un cliente
Ruta: Menú > CXC > BURO CREDITO. La pantalla se llama **Consultar Record de Credito Historico y Actual**. El uso depende de la configuración de su empresa.
1. En la caja de búsqueda escriba la identificación (formato 000-000000-0000X) y presione el botón de la lupa.
2. Revise las pestañas:
   - **Informacion General.**: **Identificación del Cliente**, **Listado de Telefonos** y **Lista de Direcciones del cliente**.
   - **Historial de Creditos.**: **Detalle de operaciones de credito** y **Detalle de operaciones de creditos cancelados**, con montos, saldo, mora y cuota.
   - **Consultas.**: fechas y entidades donde el cliente ha solicitado crédito.
3. **Imprimir** abre el reporte de la consulta en otra pestaña. **Atras** vuelve a la lista de clientes. **Regresar al cliente** aparece según la configuración de su empresa.
Arriba se muestra **ULTIMA CONSULTA** con su fecha y el nombre del archivo.
Restricciones: cada búsqueda por identificación consume una consulta del cupo de su empresa. Al agotarse aparece "NO PUEDE SEGUIR CONSULTADO, CREDITOS AGOTADOS".
Desde el cliente: según la configuración de su empresa, al editarlo tiene **Acciones** > **001) Ir a Buro** y, en la pestaña **Informacion**, **Ver Buro** con las consultas anteriores.
Ver también: Crear un cliente.

## Crear una línea de crédito
Ruta: Menú > CXC > LINEA D. CREDITO. La lista se llama **LISTA DE LINEA DE CREDITO**.
Aquí se crea el nombre de la línea. El límite, el interés y el plazo se configuran en cada cliente.
1. Presione **Nuevo**. Se abre **Agregar Linea de Credito**.
2. En la tarjeta **Datos de la línea** escriba **Nombre** (obligatorio) y, si desea, **Descripcion**.
3. Presione **Guardar** (en el teléfono, en la barra inferior). La línea queda abierta en edición y disponible en el campo **Linea** de la pestaña **CXC Lineas.** del cliente.
Para modificarla, selecciónela en la lista y presione **Editar** (se abre **Editar Linea de Credito**). **Codigo** no se puede cambiar. La descripción aparece en edición con el nombre **Direccion**.
Para eliminarla, presione **Eliminar** en la lista o en la edición y confirme "Desea eliminar este Registro...". En la lista, sin selección aparece "Seleccionar el Registro...".
Ver también: Crear un cliente.
<!-- REVISAR: eliminar no valida si la linea esta asignada a clientes; confirmar el efecto. La etiqueta "Direccion" en edicion parece un error de texto -->

## Registrar una nota de crédito de cliente
Ruta: Menú > CXC > NOTA D. CREDITO. La lista se llama **LISTA DE NOTAS DE CREDITO DE CLIENTES**.
1. Presione **Nuevo**. Se abre **Nota de crédito**.
2. En la tarjeta **Datos de la nota** revise **Fecha** (arranca en hoy), **Estado** (al crear, el único es REGISTRADO) y **Moneda**. Escriba el **Monto** y elija el **Cliente** con **Buscar** (**Limpiar** borra lo elegido).
3. Opcional, en la tarjeta **Referencias y comentario**: **Referencia 1**, **Referencia 2**, **Referencia 3** y **Comentario**.
4. Presione **Guardar** (en el teléfono, en la barra inferior). La nota queda REGISTRADA y todavía no cambia el saldo del cliente.
5. Para aplicarla, siga Aplicar o eliminar una nota de crédito de cliente.
Mensajes: "Establecer Fecha al Documento", "El monto no puede ser 0", "El monto no puede ser negativo" y "Seleccione el cliente".
Para modificarla, escriba el número en **Buscar por número…** o seleccione la fila y presione **Editar**. Arriba tiene **Nuevo**, **Atras**, **Eliminar**, **Imprimir** y **Guardar**. En **Mas** > **Archivos** adjunta documentos.
Notas: esta pantalla es para clientes; las devoluciones de productos crean su nota de crédito automáticamente, ya APLICADA. Las notas de proveedor están en CXP y las de banco en su propio módulo.
Ver también: Aplicar o eliminar una nota de crédito de cliente; Registrar una nota de débito de cliente; Notas de crédito y débito de banco.

## Aplicar o eliminar una nota de crédito de cliente
Ruta: Menú > CXC > NOTA D. CREDITO.
1. Busque la nota REGISTRADA con **Buscar por número…** o selecciónela y presione **Editar**.
2. Cambie **Estado** a APLICADO y presione **Guardar**. Solo la pantalla de edición permite este paso.
3. Al aplicarla, el monto se suma una sola vez al saldo de notas de crédito del cliente en la moneda elegida (**Balance Cordobas** o **Balance Dolares** en su ficha), aunque la vuelva a guardar. Ese saldo se puede usar para pagar facturas de contado en la fila **NOTAS CRÉD.**
4. Para borrar una nota, selecciónela y presione **Eliminar**.
Si el estado no lo permite, verá "EL REGISTRO NO PUEDE SER EDITADO POR SU ESTADO ACTUAL" o "EL REGISTRO NO PUEDE SER ELIMINADO POR SU ESTADO ACTUAL".
Restricciones: una nota que ya se usó para pagar una factura no puede eliminarse: "LA NOTA DE CREDITO YA FUE UTILIZADA, NO PUEDE ELIMINARSE".
<!-- REVISAR: confirmar si una nota APLICADA que aún no se ha usado admite editarse o eliminarse; eliminar no revierte el saldo del cliente -->
Ver también: Registrar una nota de crédito de cliente; Pagar una factura con notas de crédito del cliente (NOTAS CRÉD.); Devolver productos facturados (Devolución).

## Registrar una nota de débito de cliente
Ruta: Menú > CXC > NOTA D. DEBITO. La lista se llama **LISTA DE NOTAS DE DEBITO DE CLIENTES**.
1. Presione **Nuevo**. Se abre **Nota de débito**.
2. En la tarjeta **Datos de la nota** revise **Fecha** (arranca en hoy), **Estado** (al crear, el único es REGISTRADO) y **Moneda**. Escriba el **Monto** y elija el **Cliente** con **Buscar** (**Limpiar** borra lo elegido).
3. Opcional, en la tarjeta **Referencias y comentario**: **Referencia 1**, **Referencia 2**, **Referencia 3** y **Comentario**.
4. Presione **Guardar** (en el teléfono, en la barra inferior). La nota queda REGISTRADA y todavía no cambia el saldo del cliente.
5. Para aplicarla, ábrala en edición, cambie **Estado** a APLICADO y presione **Guardar**. Solo la pantalla de edición permite este paso. Al aplicarla, el monto se resta del saldo del cliente en la moneda elegida (**Balance Cordobas** o **Balance Dolares** en su ficha).
Mensajes: "Establecer Fecha al Documento", "El monto no puede ser 0", "El monto no puede ser negativo" y "Seleccione el cliente".
Para modificarla, escriba el número en **Buscar por número…** o seleccione la fila y presione **Editar**. Arriba tiene **Nuevo**, **Atras**, **Eliminar**, **Imprimir** y **Guardar**. En **Mas** > **Archivos** adjunta documentos.
Si el estado no lo permite, verá "EL REGISTRO NO PUEDE SER EDITADO POR SU ESTADO ACTUAL" o "EL REGISTRO NO PUEDE SER ELIMINADO POR SU ESTADO ACTUAL".
Notas: esta pantalla es para clientes; las notas de proveedor están en CXP y las de banco en su propio módulo.
<!-- REVISAR: confirmar si una nota APLICADA admite editarse o eliminarse; eliminar no revierte el saldo del cliente -->
Ver también: Registrar una nota de crédito de cliente; Notas de crédito y débito de banco.

## Ejecutar procesos de CxC: descargar el archivo de créditos para SIN Riesgo
Ruta: Menú > CXC > PROCESOS. La pantalla se llama **Procesos CxC**.
1. En la tarjeta **Subir carga SIN Riesgo** presione **Aceptar**.
2. Se abre una pestaña nueva y se descarga un archivo CSV con los datos de los créditos. El nombre incluye la fecha del día, por ejemplo `user_20261105.csv`.
Notas:
- Aunque la pantalla habla de carga, hoy el proceso solo descarga el archivo: no envía los datos a SIN Riesgo. Esa entrega debe hacerse aparte.
- El separador de columnas del archivo depende de la configuración de su empresa.
- Necesita permiso sobre esta opción del menú. Si ocurre un error, el mensaje aparece en la pestaña nueva.
<!-- REVISAR: qué créditos incluye el archivo y cómo se entrega a SIN Riesgo -->

## Campañas de WhatsApp: enviar promociones o recordatorios de cobro masivos a clientes
Ruta: Menú > CXC > CAMPAÑAS WHATSAPP. La pantalla se llama **Campañas WhatsApp** ("Envíe promociones y recordatorios de cobro a sus clientes"). Tiene dos pestañas: **Redacción de la campaña** (los 4 pasos) y **Conexión y envío** (código QR del teléfono que envía por Evolution API, envío automático o cron job y campaña en curso). Si hay mensajes pendientes, la pestaña **Conexión y envío** muestra cuántos.
La campaña se arma en 4 pasos. Avance con **Siguiente** y regrese con **Anterior**; también puede tocar el paso en la barra superior. A la derecha (o abajo en el teléfono) la **Vista previa** muestra cómo recibirá el cliente el mensaje, y arriba se ve el **Costo estimado** en USD.
1. **Mensaje** (Texto e imagen): título, imagen y texto con variables.
2. **Destinatarios** (Excel, clientes y contactos): archivo Excel, clientes registrados y/o contactos del teléfono, cantidad máxima y teléfono de prueba.
3. **Proveedor** (Envío y costo): Evolution API o Meta Cloud API.
4. **Resumen** (Revisar y enviar): cantidades, depurados, costo, pago si corresponde y botón **Enviar campaña**.
Si falta algo, al presionar **Siguiente** aparece la lista de lo que debe corregir.
Restricciones:
- Solo puede enviar si su empresa tiene las campañas habilitadas. Si no, aparece "Las campañas están deshabilitadas para esta empresa..." y puede preparar y revisar la campaña, pero el envío queda bloqueado.
- Máximo de mensajes por campaña: 1,000 o lo que indique la configuración de su empresa.
- Para enviar, el envío automático (cron job) debe estar activo (tarjeta **Envío automático (cron job)** de la pestaña **Conexión y envío**; también puede levantarlo desde el aviso del paso 4).
Notas: los mensajes quedan en una cola y se envían de forma gradual (unos 15 por minuto).
Ver también: las secciones "Campañas de WhatsApp:" de cada paso (1 a 4), plantilla de Meta, pago con Pagadito, envío automático (cron job) y conectar el teléfono de WhatsApp.

## Campañas de WhatsApp: conectar o vincular el teléfono de WhatsApp (Evolution API, código QR)
Ruta: Menú > CXC > CAMPAÑAS WHATSAPP > pestaña **Conexión y envío**.
Aquí se vincula el teléfono desde el que se envían los mensajes por Evolution API. Un punto verde en la pestaña indica que está conectado; rojo, que no.
1. Revise el estado en la tarjeta **Conexión WhatsApp (Evolution API)**: **Conectado**, **Esperando escaneo**, **Desconectado** o **Sin instancia**. Se muestra la **Instancia** y, si está conectado, el **Teléfono** y el **Perfil**.
2. Presione **Conectar WhatsApp** (si no existe la instancia, el sistema la crea) o **Volver a conectar**. Aparece un código QR.
3. En el teléfono abra WhatsApp, toque **Menú** o **Configuración** > **Dispositivos vinculados** > **Vincular un dispositivo** y escanee el código.
4. El código vence en pocos segundos: si no lo alcanza a escanear, presione **Refrescar QR**.
5. La pantalla detecta sola cuando el teléfono queda conectado (revisa cada 5 segundos por hasta 3 minutos) y muestra "WhatsApp conectado correctamente.".
6. Para revisar el estado en cualquier momento, presione el icono **Actualizar estado** (flecha circular).
Notas:
- El nombre de la instancia empieza con el tipo de su compañía (ej. miempresa_whatsapp) para identificarla en el servidor de Evolution.
- Si aparece "Evolution API aún no generó el código QR...", espere unos segundos y presione **Refrescar QR**.
- Esta conexión solo se usa con el proveedor Evolution API; Meta Cloud API no la necesita.
Ver también: Campañas de WhatsApp: reiniciar o desconectar el teléfono de WhatsApp (Conexión WhatsApp); Parámetros de la empresa: Campañas de WhatsApp.

## Campañas de WhatsApp: reiniciar o desconectar el teléfono de WhatsApp (Conexión WhatsApp)
Ruta: Menú > CXC > CAMPAÑAS WHATSAPP > pestaña **Conexión y envío**.
1. Si los mensajes por Evolution API no salen o el envío falla, presione **Reiniciar conexión**: reinicia la sesión en Evolution API ("Conexión reiniciada."). Luego presione **Actualizar estado** (flecha circular) y confirme que diga **Conectado**.
2. Si sigue **Desconectado**, presione **Volver a conectar** y escanee el nuevo código QR.
3. Para desvincular el teléfono, presione **Desconectar** y confirme. Aparece "WhatsApp desconectado.".
Restricciones:
- Después de **Desconectar** no se pueden enviar mensajes por Evolution API hasta volver a escanear el código QR.
- La pestaña necesita que su empresa tenga configurada la URL, la llave y el nombre de la instancia de Evolution API. Si falta alguno aparece un aviso (por ejemplo "Configure la URL de Evolution API en el parámetro WAHTSAP_URL_ENVIO_MENSAJE.") y los botones quedan deshabilitados: avise al administrador o a soporte de posMe.
- "Evolution API rechazó la llave (WHATSAP_TOCKEN)...": la llave configurada no es correcta; avise a soporte.
- "No se pudo conectar con Evolution API...": el servidor de Evolution no responde; intente más tarde.
Ver también: Campañas de WhatsApp: conectar o vincular el teléfono de WhatsApp (Evolution API, código QR).

## Campañas de WhatsApp: escribir el mensaje (paso 1)
Ruta: Menú > CXC > CAMPAÑAS WHATSAPP > paso **Mensaje**.
1. **Título (aparece en negrita al inicio)**: opcional, hasta 150 caracteres.
2. **Imagen (opcional)**: presione **Subir imagen** (PNG, JPG o WEBP, máximo 5 MB). Puede cambiarla con **Cambiar imagen** o quitarla con **Quitar**.
3. **Texto del mensaje**: use la barra para **Negrita**, **Cursiva**, **Tachado** y **Emojis**, o escriba *negrita*, _cursiva_ y ~tachado~.
4. Toque una variable para insertarla donde está el cursor:
   - **Variables del cliente**: {{nombre}}, {{direccion}}, {{saldo}}, {{montoPagar}}, {{fechaPago}} y {{mora}}. Los montos salen con el símbolo de la moneda del crédito y las fechas como día/mes/año.
   - **Columnas del Excel**: cada columna extra del archivo del paso 2 (por ejemplo, una columna ciudad se usa como {{ciudad}}) también es una variable.
Mensaje de validación: "Escriba el texto del mensaje, un título o suba una imagen."
Notas:
- Una variable sin valor para un cliente queda vacía en su mensaje.
- Con Meta Cloud API el título y el texto libre no se usan (se envía la plantilla); la imagen sí, si la plantilla tiene encabezado de imagen.
- Nuevas variables del cliente (otro dato de una vista del sistema) las agrega soporte en la configuración de variables de campañas.
Ver también: Campañas de WhatsApp: enviar con plantilla de Meta.

## Campañas de WhatsApp: elegir los destinatarios (paso 2)
Ruta: Menú > CXC > CAMPAÑAS WHATSAPP > paso **Destinatarios**. Active uno o varios orígenes.
Desde archivo Excel:
1. Presione **Descargar plantilla** para obtener un modelo con las columnas telefono, mensaje, imagen y nombre.
2. Columnas: **telefono** (obligatoria); **mensaje** (opcional: si la llena, esa fila usa su propio texto en lugar del general); **imagen** (opcional: enlace https a una imagen para esa fila); cualquier otra columna se puede usar como variable.
3. Presione **Seleccione un archivo .xlsx, .xls o .csv**. Se muestran el nombre, la cantidad de filas y **Primeras filas del archivo**. Use **Cambiar archivo** o **Quitar**.
Clientes registrados:
1. Active **Clientes registrados**. Solo entran clientes con teléfono y con la casilla **Permite WhatsApp Publicidad** marcada en su ficha (CXC > CLIENTES, pestaña **Informacion**; márquela solo si el cliente aceptó promociones), salvo que desmarque **Excluir clientes que no aceptan promociones**.
2. Filtros opcionales: **Solo con saldo pendiente**, **Solo con mora** y **Categoría** (**Todas las categorías** por defecto).
Excluir clientes que no aceptan promociones:
1. Viene marcada. El sistema busca cada teléfono (del Excel, de los contactos del teléfono o de clientes) entre los clientes de la base de datos, incluidos sus otros teléfonos, y no envía a los que no tienen marcada **Permite WhatsApp Publicidad**: esos clientes pidieron no recibir más mensajes.
2. En el resumen (paso 4) se cuentan en **No aceptan promociones** y en **Registros depurados** con el motivo "No acepta promociones".
3. Si la desmarca, aparece el aviso "Se enviará también a clientes que pidieron no recibir promociones." y esos clientes sí reciben la campaña. Se recomienda dejarla marcada.
Contactos del teléfono:
1. Primero conecte el teléfono en la pestaña **Conexión y envío**.
2. Active **Contactos del teléfono**. El sistema consulta los contactos de ese WhatsApp y muestra **Contactos encontrados** con los primeros 5. Use **Actualizar** para volver a consultarlos.
3. No incluye grupos. De cada contacto solo se conoce su nombre de WhatsApp (variable nombre); las demás variables quedan vacías.
Mensajes: "Elija al menos un origen de destinatarios: Excel, clientes registrados o contactos del teléfono.", "Cargue el archivo Excel o desactive esa opción." y "El teléfono conectado no tiene contactos; elija otro origen de destinatarios."
Notas:
- Si un teléfono viene en el Excel y también es de un cliente, se usa la fila del Excel. Si un contacto del teléfono ya viene en el Excel o en clientes, se usa ese registro.
- Al enviar, los contactos se consultan de nuevo, por lo que la cantidad puede variar si cambió el teléfono.
- El archivo acepta hasta 1.5 veces el máximo de mensajes (1,500 si el máximo es 1,000). Si trae más, solo se toman las primeras filas y se avisa: divida el archivo.
- Los números de 8 dígitos se completan con 505 al inicio. Un teléfono válido queda con 11 a 15 dígitos.
Ver también: Crear un cliente; Campañas de WhatsApp: limitar la cantidad de mensajes o enviar una prueba.

## Campañas de WhatsApp: limitar la cantidad de mensajes o enviar una prueba
Ruta: Menú > CXC > CAMPAÑAS WHATSAPP > paso **Destinatarios** > tarjeta **Alcance y prueba**.
1. **Cantidad máxima de mensajes**: déjelo vacío (o en 0) para enviar a todos los destinatarios válidos. Si escribe un número menor que los válidos (por ejemplo 100 de 1,000 clientes o filas del Excel), el sistema elige los destinatarios al azar. No puede superar el máximo por campaña de su empresa.
2. **Teléfono de prueba (opcional)**: si lo llena, la campaña envía un solo mensaje a ese número, con los datos del primer destinatario. Si no hay destinatarios válidos (o no eligió Excel ni clientes), el mensaje de prueba se envía igual, con las variables vacías. Escriba 8 dígitos (se antepone 505) o de 11 a 15 dígitos con código de país (ej. 50588887777).
3. En el resumen aparece **Modo prueba** y el botón cambia a **Enviar prueba**; confirme en **Confirmar mensaje de prueba**. Al terminar se ve "Mensaje de prueba enviado a la cola".
Mensajes: "La cantidad máxima de mensajes debe ser un número entero entre 1 y ..." y "El teléfono de prueba debe tener 8 dígitos o entre 11 y 15 con código de país (ej. 50588887777)."
Notas:
- El envío de prueba no requiere pago.
- Con selección al azar el resumen muestra **No seleccionados** y "Seleccionados ... de ... válidos al azar"; el envío elige su propia muestra, que puede ser distinta a la del resumen.
- Para enviar la campaña real, borre el teléfono de prueba.
Ver también: Campañas de WhatsApp: revisar el resumen y enviar (paso 4).

## Campañas de WhatsApp: elegir el proveedor y ver el costo (paso 3)
Ruta: Menú > CXC > CAMPAÑAS WHATSAPP > paso **Proveedor**. Elija una tarjeta:
- **Evolution API**: "Mensaje libre con texto, imagen y variables desde su número conectado." Costo fijo por campaña: 10 USD (hasta el máximo de mensajes).
- **Meta Cloud API**: "API oficial; requiere una plantilla aprobada por Meta." Costo por mensaje: 0.023 USD por cada mensaje válido.
1. Toque la tarjeta del proveedor. El costo se recalcula en vivo.
2. Si eligió Meta Cloud API, configure la tarjeta **Plantilla** (es obligatoria).
3. Presione **Siguiente** para ir al resumen.
Notas:
- "El costo es estimado; el monto final se confirma en el resumen."
- Los montos de costo dependen de la configuración de su empresa.
- Con Meta Cloud API el editor libre del paso 1 queda deshabilitado.
- Con Evolution API el teléfono de la empresa debe estar **Conectado** en la pestaña **Conexión y envío**.
Ver también: Campañas de WhatsApp: enviar con plantilla de Meta; Campañas de WhatsApp: conectar o vincular el teléfono de WhatsApp (Evolution API, código QR).

## Campañas de WhatsApp: enviar con plantilla de Meta
Ruta: Menú > CXC > CAMPAÑAS WHATSAPP > paso **Proveedor** > **Meta Cloud API** > tarjeta **Plantilla**.
Meta solo permite enviar campañas con plantillas aprobadas (el cliente no le escribió en las últimas 24 horas).
1. Elija **Aprobadas** y presione **Cargar plantillas** (luego **Recargar**). Elija la **Plantilla aprobada**.
2. O elija **Escribir manual** y complete **Nombre de la plantilla**, **Idioma** (ej. es), **Encabezado** (**Sin encabezado de imagen** o **Imagen**), **Tipo de variables** (**Numeradas (1, 2, 3...)** o **Con nombre**) y **Cantidad de variables** o **Nombres de variables (separados por coma)**.
3. En **Valores de las variables**, para cada variable elija el **Origen**: **Variable del cliente**, **Columna del Excel** o **Texto fijo**, y su **Valor**.
4. Si la plantilla tiene encabezado de imagen, suba la imagen en el paso 1 o agregue la columna imagen al Excel.
Mensajes: "Seleccione o escriba la plantilla de Meta.", "Indique el idioma de la plantilla.", "Asigne un valor a la variable ..." y "La plantilla requiere una imagen de encabezado."
Notas:
- Si aparece "No está configurado WHATSAP_META_WABA_ID...", no se pueden consultar las plantillas: escríbala manualmente o pida a soporte que configure la cuenta de Meta.
- Una variable sin valor para un cliente se envía como "-".
- Las plantillas se crean y aprueban en la cuenta de Meta de su empresa, no en posMe.

## Campañas de WhatsApp: revisar el resumen y enviar (paso 4)
Ruta: Menú > CXC > CAMPAÑAS WHATSAPP > paso **Resumen**.
1. El sistema calcula la campaña ("Calculando destinatarios y mensajes..."). Si falla, presione **Reintentar**.
2. Revise **Mensajes a enviar**, **Depurados**, **Excel / Clientes** y **Costo USD**, la **Muestra de mensajes** y el tiempo aproximado.
3. En **Registros depurados** vea **Teléfono**, **Nombre**, **Origen** y **Motivo** (Teléfono vacío, Teléfono inválido, No acepta promociones, Duplicado o Excede el máximo). Use **Filtrar por motivo** y **Anterior** / **Siguiente** (se muestran hasta 1,000).
4. Si cambió algo, presione **Actualizar resumen**.
5. Si la campaña requiere pago, primero presione **Pagar USD ...** (ver Campañas de WhatsApp: pagar la campaña con Pagadito).
6. Presione **Enviar campaña** (en el teléfono, **Enviar**) y confirme en **Confirmar envío**.
7. Aparece "Campaña enviada a la cola" con los mensajes encolados. **Nueva campaña** empieza otra.
Restricciones: el envío se bloquea si las campañas están deshabilitadas, si no hay mensajes válidos, si falta el pago o si "La campaña supera el máximo de ... mensajes": reduzca destinatarios con filtros, el archivo o la **Cantidad máxima de mensajes**. También si aparece "No se puede activar la campaña, primero hay que levantar el cron job.": presione **Levantar Cron Job** en ese mismo aviso.
Notas: los mensajes se envían en segundo plano de forma gradual con el envío automático (cron job), que se ejecuta cada minuto; si nunca salen, revise que la tarjeta **Envío automático (cron job)** diga Activo.
Ver también: Campañas de WhatsApp: levantar o dar de baja el envío automático (cron job).

## Campañas de WhatsApp: pagar la campaña con Pagadito
Ruta: Menú > CXC > CAMPAÑAS WHATSAPP > paso **Resumen**.
Las campañas de hasta 10 mensajes (o lo que indique la configuración de su empresa) y los envíos de prueba no requieren pago. Si la campaña supera los mensajes gratuitos y tiene costo, aparece "Esta campaña supera ... mensajes gratuitos: realice el pago para enviarla" y **Enviar campaña** queda bloqueado.
1. Presione **Pagar USD ...** (en el teléfono, **Pagar**) y acepte en **Confirmar pago**. Será redirigido a Pagadito.
2. Pague en Pagadito. Al volver, el sistema confirma el pago, informa el NAP (número de aprobación) y aparece **Pago aprobado disponible**.
3. Presione **Enviar campaña**.
4. Si al volver de Pagadito no se reflejó el pago, presione **Verificar pago**: consulta en Pagadito los pagos pendientes de los últimos 7 días. Mientras tanto la pantalla muestra "Verificando pago..." y al terminar recalcula el resumen.
Notas:
- El borrador de la campaña se conserva al ir y volver de Pagadito.
- El pago cubre una campaña de esa cantidad de mensajes (o menos), del mismo proveedor, y se usa una sola vez.
- Según la configuración de su empresa, puede enviar campañas sin pagar.
Mensajes: "... supera los ... gratuitos: realice el pago con Pagadito antes de enviarla." y "El pago ... ya fue utilizado por otra campaña."
Ver también: Campañas de WhatsApp: revisar el resumen y enviar (paso 4).

## Campañas de WhatsApp: levantar o dar de baja el envío automático (cron job)
Ruta: Menú > CXC > CAMPAÑAS WHATSAPP > pestaña **Conexión y envío** > tarjeta **Envío automático (cron job)**.
Los mensajes de las campañas quedan en una cola. El cron job es una tarea automática del servicio cron-job.org que se ejecuta cada minuto y envía hasta 15 mensajes cada vez, con una pausa de 3 segundos entre mensajes. Debe estar activo para enviar cualquier campaña, incluso los mensajes de prueba.
1. Revise el estado de la tarjeta: **Activo · Job N** (con "Activo desde: ..."), **Sin cron job** o **Consultando...**.
2. Si dice **Sin cron job**, presione **Levantar Cron Job**. Aparece "Cron job levantado." y el estado cambia a Activo.
3. Para refrescar el estado, presione el icono **Actualizar estado** (flecha circular).
4. Para detener el envío automático, presione **Dar de baja Cron Job** y confirme. Los mensajes que estén en la cola dejan de enviarse y no podrá enviar campañas hasta levantarlo de nuevo.
Restricciones:
- Sin cron job activo, en el paso **Resumen** aparece "No se puede activar la campaña, primero hay que levantar el cron job." y no se puede enviar la campaña, ni el mensaje de prueba, ni pagar. Puede presionar **Levantar Cron Job** en ese mismo aviso.
- Si aparece "Falta configurar el parámetro CXC_ADVERTISING_CRONJOB_API_KEY.", el botón **Levantar Cron Job** queda deshabilitado: pida al administrador o a soporte de posMe que configure la clave de cron-job.org.
- Solo funciona si posMe está en un servidor accesible desde Internet.
Ver también: Campañas de WhatsApp: errores al levantar el envío automático (cron job).

## Campañas de WhatsApp: errores al levantar el envío automático (cron job)
Ruta: Menú > CXC > CAMPAÑAS WHATSAPP > pestaña **Conexión y envío** > tarjeta **Envío automático (cron job)**. Los errores se muestran en rojo dentro de la tarjeta.
- "La URL del sistema (...) no es accesible desde Internet; cron-job.org no podrá invocarla.": posMe está instalado de forma local (en la misma computadora o en la red interna). El cron job solo funciona cuando el sistema está en un servidor accesible desde Internet.
- "cron-job.org: API key inválida (401)...": la clave configurada no es correcta. Avise al administrador o a soporte de posMe.
- "Cuota de cron-job.org agotada (100 peticiones/día...). Intente más tarde.": se alcanzó el límite diario del servicio. Espere e intente más tarde.
- "cron-job.org: servicio no disponible (...). Intente más tarde.": el servicio no responde; intente más tarde.
- Si el cron job se borró desde el panel de cron-job.org, la tarjeta puede seguir diciendo Activo y los mensajes no salen: presione **Dar de baja Cron Job** para limpiar el estado y luego **Levantar Cron Job**.
- Si los mensajes de una campaña no salen, presione **Actualizar estado** y confirme que diga Activo; si persiste, avise a soporte.
Ver también: Campañas de WhatsApp: levantar o dar de baja el envío automático (cron job).

## Campañas de WhatsApp: ver la campaña en curso, mensajes pendientes y cancelarla
Ruta: Menú > CXC > CAMPAÑAS WHATSAPP > pestaña **Conexión y envío** > tarjeta **Campaña en curso** (debajo de Envío automático).
1. Al abrir la pantalla o la pestaña y después de enviar una campaña, la tarjeta muestra **En curso** si quedan mensajes por enviar o **Sin pendientes** si la cola está vacía.
2. Revise **Mensajes pendientes** (los que faltan por enviar), **Tiempo estimado** (unos 15 mensajes por minuto) y **Con error (no se reintentan)** (mensajes que fallaron todos sus intentos).
3. Mientras haya pendientes la tarjeta se actualiza sola cada 30 segundos; para actualizarla de inmediato presione el botón de flecha circular.
4. Para detener la campaña presione **Cancelar campaña (eliminar pendientes)** y confirme: se eliminan de la cola todos los mensajes que faltaban por enviar.
Notas: la cancelación elimina los pendientes de todas las campañas encoladas de la empresa, no solo de la última. Los mensajes ya enviados no se pueden revertir y el pago de Pagadito ya usado no se devuelve. El mensaje que se esté enviando justo en ese momento puede salir igual. Si aparece "Hay mensajes pendientes pero el cron job no está activo", presione **Levantar Cron Job** para que se envíen. Cancelar la campaña no cancela los avisos automáticos (taller, garantías, caja, recordatorios): van en otra cola.
Ver también: Campañas de WhatsApp: levantar o dar de baja el envío automático (cron job); Campañas de WhatsApp: revisar el resumen y enviar (paso 4); Avisos automáticos por WhatsApp: cuándo llegan (cola de envío).

## Avisos automáticos por WhatsApp: cuándo llegan (cola de envío)
Ruta: no tiene pantalla; los avisos se generan solos al guardar documentos o en procesos programados.
Estos avisos no salen al instante: se ponen en una cola y se envían en orden en pocos minutos:
- Órdenes de taller (ADM TALLER > TALLER) y garantías (ADM TALLER > GARANTIA).
- Facturas, según la configuración de su empresa.
- Reporte diario de caja y monitor de caja (llegan al número del dueño del comercio).
- Recordatorios de posMe y mensajes masivos diarios, incluidos los recordatorios de membresías de gimnasio y de cobranza por cuotas.
- Recordatorios automáticos de compras, laptops y cumpleaños (según el tipo de negocio).
Siguen saliendo al momento: los mensajes de la pantalla de conversaciones, el agente de IA, el carnet en PDF, las encuestas, los pedidos (ADM TALLER > PEDIDOS), el registro de usuario y el aviso al eliminar una cita.
Notas:
- La cola la envía el mismo envío automático (cron job) de CXC > CAMPAÑAS WHATSAPP. Si está dado de baja, los avisos esperan en la cola hasta que se levante.
- Los avisos salen antes que los mensajes de campañas, aunque haya una campaña en curso.
- Cancelar una campaña no cancela estos avisos.
- Los avisos salen por el proveedor de WhatsApp de su empresa (Evolution API, Meta Cloud API o LiveConnect). Si no llegan, avise a soporte de posMe.
- Al guardar una notificación en SEGURIDAD > CONFIG. NOTI no se envía ningún WhatsApp.
Ver también: Campañas de WhatsApp: levantar o dar de baja el envío automático (cron job); Parámetros de la empresa: Proveedor de WhatsApp (Evolution, Meta Cloud API o LiveConnect).

## Usar la lista de conversaciones con clientes (tablero por estado)
Ruta: entre a la lista de conversaciones con clientes.
Las conversaciones se muestran en un tablero con una columna por cada estado del cliente (por ejemplo, PROSPECTO o SEGUIMIENTO), cada una con su color.
- En cada columna, arriba está la última conversación atendida y abajo la más antigua. Si hay muchas, la columna tiene su propia barra de desplazamiento.
- Junto al nombre del estado se ve la cantidad de conversaciones y, en rojo, los mensajes sin leer.
- Solo aparecen los estados que tienen conversaciones. Si no caben, desplace el tablero hacia los lados.
- En el teléfono se ve un estado a la vez: deslice hacia los lados o toque el nombre del estado arriba.
Para escribirle a un cliente que no está en su lista, presione **Iniciar**. La pantalla aparece en blanco:
1. En el cuadro de búsqueda, arriba a la derecha, escriba el teléfono, el nombre o el apellido del cliente (también sirve el código o la identificación).
2. Mientras escribe se muestran los 10 primeros clientes que coinciden. Si no ve el que busca, escriba más datos.
Para filtrar la lista, presione la pestaña azul del borde derecho y, en **Filtrar**, elija:
- **Todas**: muestra todas las conversaciones.
- **No leídas**: solo las que tienen mensajes sin leer.
- **No contestadas**: solo aquellas donde el último mensaje es del cliente y todavía no se le ha respondido, aunque ya se haya leído.
Entre paréntesis se ve la cantidad de cada una. Se puede combinar con Estado, Categoría y Subcategoría; **Limpiar filtros** los quita todos.
Para abrir una conversación, en la tarjeta:
1. Presione el botón azul con el icono de ventana (**Abrir aquí**) o toque la tarjeta para abrirla en una ventana sobre la lista. Se cierra con la X y, en el teléfono, también con el botón atrás.
2. Presione el icono de flecha hacia afuera (**Abrir en nueva pestaña**) para abrirla aparte y dejar la lista como está.
Para dejar una conversación pendiente, presione en su tarjeta el icono de sobre (**Marcar como no leído**). Queda sin leer aunque ya se haya leído, hasta que alguien la abra de nuevo. El botón no aparece en **Iniciar**.
Para trasladar una conversación a otro estado (mover la tarjeta a otra bandeja o columna):
1. En la computadora, arrastre la tarjeta con el mouse. En el teléfono, mantenga presionada la tarjeta y muévala sin levantar el dedo.
2. Los estados permitidos se resaltan, aunque estén vacíos; los no permitidos se ven atenuados. Suelte la tarjeta sobre el estado deseado (en el teléfono también sirve el nombre del estado, arriba).
3. Si desea, escriba un comentario. Es opcional y se guarda en la conversación como mensaje interno; no se envía al cliente.
4. Presione **Trasladar**. Cambia el estado del cliente y la tarjeta pasa a la otra columna.
Los traslados permitidos dependen del flujo de estados configurado y de los permisos de su rol. No se puede trasladar desde **Iniciar**.
Para cerrar una sola conversación, presione en su tarjeta el botón rojo pequeño con una X (**Cerrar conversación**) y confirme con **Sí, cerrar**. Si tiene mensajes sin leer, se marcan como leídos. El botón no aparece en **Iniciar**.
Para cerrar varias conversaciones a la vez, presione la pestaña azul del borde derecho y, en **Cerrar conversaciones**, marque una o varias opciones:
- **Cerrar todas las conversaciones**: todas las abiertas de la empresa.
- **Cerrar las asignadas a mí**: solo las suyas.
- **Cerrar las de clientes en estado**: elija el estado del cliente.
- **Cerrar las que no tienen interacción**: escriba los días (por defecto, más de 7).
Si marca varias, se cierran solo las que cumplan todas a la vez: por ejemplo, las asignadas a usted que además tengan más de 7 días sin interacción. **Cerrar todas las conversaciones** solo cierra todas si la marca sola. Presione **Aplicar**, revise la cantidad y confirme con **Sí, cerrar**.
Notas: el orden y el color de los estados los configura soporte. Un estado sin orden configurado se muestra al final.
Ver también: Usar la pantalla de conversación con el cliente (chat, datos del cliente y nota interna).

## Usar la pantalla de conversación con el cliente (chat, datos del cliente y nota interna)
Ruta: en la lista de conversaciones, abra la conversación del cliente.
La pantalla funciona como un chat: solo se desplazan los mensajes y la caja **Escribe tu mensaje...** siempre queda visible abajo, en computadora y en teléfono.
Botones del encabezado (en el teléfono solo se ve el icono):
- Flecha: vuelve a la lista de conversaciones.
- **Internos** (embudo): muestra solo los mensajes internos. Para volver, presione **Ver todos**.
- **Mensaje** (avión de papel): abre a la izquierda el panel **Enviar Mensaje**, para escribir a otro teléfono o guardar una nota con **Mensaje Interno (no enviar por WhatsApp)**.
- **Cliente** (persona): abre a la derecha los datos del cliente y los **Colaboradores** asignados. También se abre tocando el nombre del cliente. Si cambia algo, presione **Guardar**.
Para cerrar la conversación, en el panel **Cliente** toque el botón rojo **Finalizar** y presione **Guardar**. Con el botón verde **Mantener** la conversación sigue abierta. El botón solo queda marcado: nada cambia hasta presionar **Guardar**.
En la computadora el panel **Cliente** aparece abierto al lado del chat y se puede ocultar con el mismo botón. En el teléfono se cierra con la X o tocando fuera del panel.
En la caja de escribir: clip para adjuntar una o varias imágenes o documentos, micrófono para grabar audio, borrador para limpiar y el botón azul para enviar. El micrófono se muestra cuando la caja está vacía.
Para enviar varias imágenes o documentos a la vez:
1. Presione el clip y seleccione uno o varios archivos, o cópielos y péguelos (Ctrl + V) en la caja de escribir. Puede repetirlo para agregar más.
2. Revise los archivos sobre la caja de escribir. Con la X quita el que no desea enviar.
3. Si desea, escriba un texto. Es opcional y acompaña solo al primer archivo.
4. Presione enviar. Los archivos salen uno por uno, en orden.
Notas:
- Se aceptan imágenes PNG, JPG y WEBP, y documentos PDF.
- Si un archivo falla, el envío se detiene y los pendientes quedan en la lista para reintentar.
- Los archivos sin texto se envían al cliente sin la firma del colaborador.
- El panel Enviar Mensaje también permite varios archivos y texto opcional.
Ver también: Ver a quién se notificó un mensaje de WhatsApp de un cliente (conversación con cliente).

## Ver a quién se notificó un mensaje de WhatsApp de un cliente (conversación con cliente)
Ruta: en la lista de conversaciones (por ejemplo, la pestaña **LISTA DE CONVERSACIONES MIAS**), abra la conversación del cliente.
<!-- REVISAR: nombre exacto de la opción de menú de conversaciones (CRM / WhatsApp) y cómo se abre la conversación desde la lista -->
Cuando un cliente escribe por WhatsApp, posMe avisa automáticamente al colaborador que atiende la conversación: el último colaborador vigente que respondió o, si nadie ha respondido, el primero asignado.
Cada aviso queda registrado en el **Chat** como un mensaje de sistema con el texto "🔔 Se le ha notificado a: (nombre del colaborador) | Teléfono: (número)".
Cómo reconocer cada mensaje en el **Chat**:
- Cliente: azul claro, a la izquierda.
- Colaborador: azul, a la derecha.
- Mensaje interno: amarillo.
- Sistema: gris, centrado, con borde punteado y la etiqueta **Sistema** (sin foto).
- Agente de IA: morado, con el encabezado **🤖 IA** (si su empresa usa el agente de IA de WhatsApp).
Notas:
- Mientras el agente de IA atiende al cliente (estado IA atendiendo), la conversación no se asigna ni se avisa a los colaboradores.
- El mensaje de sistema no se envía al cliente por WhatsApp; es solo informativo.
- Solo aparece si realmente se intentó enviar el aviso. Si no hay un colaborador vigente o este no tiene teléfono principal, no se registra.
- Sirve para saber a quién y a qué teléfono se avisó de cada mensaje que entra.
Ver también: Agregar teléfonos y correos de un colaborador.

## Ver en la conversación los mensajes que envío por WhatsApp desde el celular de la empresa
Ruta: abra la conversación del cliente.
Si su empresa usa WhatsApp con Evolution API (según la configuración de su empresa), los mensajes que se envían a un cliente directamente desde el celular de la empresa (en WhatsApp normal, no desde posMe) también quedan guardados en la conversación del cliente.
- Se guardan textos, imágenes, stickers, audios y notas de voz, videos, PDF y otros documentos, y ubicaciones (como enlace de Google Maps). Si el mensaje responde a otro, se muestra la referencia al mensaje citado.
- Aparecen como mensaje del colaborador (azul, a la derecha), ya marcados como leídos. Actualizan el último mensaje y la última actividad de la conversación, pero no suman mensajes sin leer.
- No avisan a los colaboradores ni cambian la categoría del cliente.
- Si el cliente no existía, se crea solo (con su número de teléfono como nombre) y se le abre una conversación con colaboradores asignados, igual que cuando el cliente escribe primero.
- Los mensajes enviados desde posMe (pantalla de conversación, notificaciones, cobranza) no se repiten: el sistema los reconoce y no los guarda dos veces.
- Si el archivo no se pudo descargar, el mensaje queda como texto con la nota "[Archivo ... no disponible]".
Restricciones: no se guardan los mensajes enviados a su propio número, ni los de grupos, estados o canales.
Notas: en Evolution API el webhook de la instancia debe tener activado el evento MESSAGES_UPSERT (lo configura soporte o el administrador).
Ver también: Ver a quién se notificó un mensaje de WhatsApp de un cliente (conversación con cliente).

## Ver en grande una imagen de la conversación con el cliente (zoom)
Ruta: abra la conversación del cliente.
1. Ubique el mensaje con imagen, enviado o recibido. Las imágenes de los últimos 7 días se ven en pequeño dentro de la conversación y van apareciendo de una en una, de la más reciente hacia atrás; las más antiguas muestran el botón **Ver imagen**.
2. Haga clic en la imagen pequeña o en **Ver imagen**. La imagen se abre a pantalla completa.
3. Para acercar o alejar use los botones **+** y **-**, la rueda del mouse, o dos dedos en el celular. Con doble clic se acerca y con otro doble clic vuelve al tamaño normal.
4. Con la imagen ampliada, arrástrela para ver otras partes. El botón del porcentaje la ajusta de nuevo a la pantalla.
5. Para salir presione la **X** o la tecla Escape.

## Eliminar o borrar un mensaje de la conversación con el cliente (WhatsApp)
Ruta: abra la conversación del cliente.
1. Ubique el mensaje enviado por el agente. Junto a la hora aparece la etiqueta roja **Eliminar** (icono de papelera).
2. Haga clic en **Eliminar**. Se abre la ventana **Eliminar mensaje**, que muestra el texto del mensaje.
3. Presione **Eliminar** para confirmar o **Cancelar** para no hacer nada.
4. El mensaje desaparece de la conversación en posMe para todos los usuarios.
Quién puede eliminar:
- El agente que escribió el mensaje.
- Los usuarios administradores o administradores de la compañía: pueden eliminar cualquier mensaje de agente, incluidos los de la IA, las notas internas y los enviados desde el teléfono de la empresa.
Restricciones: los mensajes recibidos del cliente y los mensajes de sistema no se pueden eliminar. Solo se pueden eliminar mensajes con un día (24 horas) o menos de enviados; en los más antiguos no aparece la etiqueta **Eliminar**.
Notas:
- El mensaje no se borra físicamente: queda anulado y se registra quién y cuándo lo eliminó.
- Si el mensaje se envió desde esta pantalla por WhatsApp (Evolution API), posMe intenta borrarlo también del WhatsApp del cliente ("eliminar para todos"). WhatsApp solo lo permite con mensajes recientes (unos 2 días).
- Si no se puede borrar del WhatsApp del cliente (mensaje antiguo, enviado antes de esta mejora, enviado por la IA o desde el teléfono, o por un proveedor que no lo permite como Meta Cloud API), el mensaje igual se elimina en posMe y la pantalla muestra un aviso que empieza con "Mensaje eliminado en posMe.".
- Las notas internas (mensaje interno) solo se eliminan en posMe; nunca se enviaron al cliente.
Ver también: Ver a quién se notificó un mensaje de WhatsApp de un cliente (conversación con cliente).

## Agente de IA de WhatsApp: qué hace y cuándo pasa la conversación a una persona
Ruta: conversaciones con clientes por WhatsApp (Evolution API); se activa según la configuración de su empresa.
<!-- REVISAR: nombre exacto del menú de conversaciones -->
Cuando está activo, una inteligencia artificial contesta al cliente por WhatsApp:
1. Entiende qué necesita el cliente (su intención).
2. Le pide, con tono natural, los datos que hacen falta.
3. Cuando los tiene, pasa (deriva) la conversación a una persona, asignada con la regla de siempre, y le avisa al cliente con un mensaje.
Qué atiende depende del tipo de negocio. En posMe: consulta de saldo de cuentas por cobrar (solo a un cliente con identidad verificada), soporte técnico (pide datos y una captura de pantalla) y prospectos de venta (toma sus datos).
Estados de la IA en una conversación:
- IA atendiendo: la IA contesta. Mientras tanto la conversación no se asigna ni se avisa a los colaboradores.
- IA derivó a un asesor: ya se pasó a una persona. Según la configuración de su empresa, la IA puede seguir contestando mientras ningún colaborador escriba.
- Atiende un asesor: un colaborador escribió o tomó la conversación; la IA deja de responder.
- Atendida por IA: la IA resolvió el caso.
También se pasa a una persona si el cliente envía un segundo audio, si la IA falla o si la IA llega a su límite de respuestas. Los stickers sin texto no se contestan.
Al cerrar la conversación o marcarla atendida por IA, la próxima conversación nueva del cliente la vuelve a atender la IA.
Notas: si el cliente le pregunta directamente, la IA no afirma ser una persona.
Ver también: Ver qué hizo el agente de IA en una conversación (tarjeta Agente IA); Tomar una conversación de la IA o marcarla atendida por IA.

## Agente de IA de WhatsApp: qué no responde y de dónde saca los precios, planes y combos
Ruta: conversaciones con clientes por WhatsApp; se activa según la configuración de su empresa.
Qué NO responde el agente de IA (reglas fijas, iguales para todas las empresas):
- Código, archivos o programación, ni en qué lenguaje o tecnología está hecho el sistema.
- Soluciones técnicas: ante un problema técnico toma los datos del cliente y pasa el caso a un asesor.
- Temas fuera de contexto: quién es el dueño, cuántos empleados hay, la hora, cultura general, etc.
De dónde saca la información:
- Precios, planes, combos y promociones: del documento de ventas configurado en WHATSAPP_AI_AGENT_SALES_DOC_URL, con la herramienta buscar_info_ventas (asignada a la intención "prospecto"). Da los montos tal como vienen en el documento, sin calcular descuentos ni precios nuevos.
- Dudas de uso del sistema: del manual de usuario.
Notas: la IA nunca inventa precios. Si no hay documento de ventas configurado o el dato no aparece en él, le dice al cliente que un asesor se lo confirma.
Ver también: Agente de IA de WhatsApp: qué hace y cuándo pasa la conversación a una persona; Parámetros de la empresa: Agente de IA de WhatsApp.

## Ver qué hizo el agente de IA en una conversación (tarjeta Agente IA)
Ruta: lista de conversaciones > abra la conversación del cliente.
En la lista de conversaciones:
- Etiqueta morada **🤖 IA atendiendo**: la IA está contestando al cliente.
- Etiqueta morada clara **🤖 IA derivó**: la IA ya pasó la conversación a una persona.
- Al pasar el mouse sobre la etiqueta se ve la intención del cliente (por ejemplo, soporte o consulta de saldo).
En el **Chat**, arriba de los mensajes, la tarjeta **🤖 Agente IA** muestra:
- El estado: IA atendiendo, IA derivó a un asesor, Atiende un asesor o Atendida por IA.
- La intención del cliente y, si aplica, **Identidad verificada**.
- Con **Ver detalle**: **Resumen** del caso y **Motivo del traspaso** (por qué se pasó a una persona).
- Los datos que la IA le pidió al cliente, uno por línea.
- **Adjuntos**: enlaces numerados (por ejemplo, la captura que envió el cliente); se abren en otra pestaña.
Los mensajes que escribió la IA aparecen en el **Chat** en burbuja morada con el encabezado **🤖 IA**.
Notas: la tarjeta solo aparece en las conversaciones que atendió el agente de IA.
Ver también: Tomar una conversación de la IA o marcarla atendida por IA; Agente de IA de WhatsApp: qué hace y cuándo pasa la conversación a una persona.

## Tomar una conversación de la IA o marcarla atendida por IA
Ruta: abra la conversación del cliente > tarjeta **🤖 Agente IA**.
Los botones solo aparecen si el estado es IA atendiendo o IA derivó a un asesor.
Para atender usted al cliente:
1. Presione **Tomar conversación**.
2. En la ventana de confirmación ("La IA dejará de contestar en esta conversación y la atenderás tú.") presione **Confirmar**.
3. El estado cambia a Atiende un asesor y la IA ya no responde en esta conversación.
Para cerrar un caso que la IA resolvió:
1. Presione **Marcar atendida por IA**.
2. En la ventana de confirmación presione **Confirmar**. La conversación se cierra como atendida por la IA.
3. El próximo mensaje del cliente abre una conversación nueva que atenderá la IA.
Para no hacer nada, presione **Cancelar** en la ventana.
Notas:
- Si usted escribe al cliente desde la conversación, la IA también deja de responder, aunque no haya presionado **Tomar conversación**.
- Si aparece un aviso de configuración al marcar atendida por IA, falta configurar la etapa de "atendida por IA" de su empresa; contacte a soporte.
- La opción **Cerrar todas las conversaciones** de la lista no las marca como atendidas por IA.
<!-- REVISAR: si Tomar conversación asigna la conversación al usuario cuando estaba en estado IA atendiendo (hoy solo cambia el estado) -->
Ver también: Ver qué hizo el agente de IA en una conversación (tarjeta Agente IA).

## Registrar un gasto
Ruta: Menú > CXP > GASTOS. La lista se llama **LISTA DE GASTOS**.
1. Presione **Nuevo**. Se abre **Gasto:#**.
2. En **Informacion**, tarjeta **Datos del documento**: **Fecha** (arranca en hoy), **Sucursal**, **Estado** y, si quiere, las referencias. **Cambio** y **Aplicado** no se cambian a mano.
3. En la tarjeta **Clasificación del gasto** elija **Tipo**, **Categoria** (cambia según el **Tipo**) y **Clasificación**.
4. En **Referencias**, tarjeta **Montos**: **Moneda**, **Monto** (por ejemplo 1,500.25) e **IVA**. **Total** (Monto + IVA) se calcula solo.
5. Opcional, tarjeta **Proveedor y factura**: con **Buscar** elija **Proveedor** y luego **Factura**, que muestra su saldo pendiente. Cambiar la **Moneda** borra la factura elegida.
6. Opcional: en **Comentario** escriba la **Descripcion**.
7. Presione **Guardar** (en el teléfono, en la barra inferior).
Según la configuración de su empresa, las referencias pueden tener otro nombre, algunos campos pueden ocultarse o los montos pueden aparecer en **Informacion**.
Mensajes: "Establecer Fecha al Documento", "El monto no puede ser 0", "Categoria de Gasto es obligatorio", "Seleccione el proveedor" y, con el ciclo contable cerrado, "EL DOCUMENTO NO PUEDE INGRESAR, EL CICLO CONTABLE ESTA CERRADO".
Al pasar **Estado** a APLICADO en la edición, si eligió **Factura** el **Total** se abona a esa factura.
Para modificarlo, use **Editar**. Arriba: **Nuevo**, **Atras**, **Eliminar**, **Imprimir** y **Guardar**; **Archivos** adjunta documentos. Un gasto aplicado con proveedor solo se elimina si es el último de ese proveedor: "SOLO PUEDE ELIMINAR EL ULTIMO GASTO DEL CLIENTE...".
<!-- REVISAR: efecto contable de aplicar -->
Ver también: Crear un proveedor.

## Qué contiene el menú CXP
Ruta: Menú > CXP (cuentas por pagar).
- **RETENCION**: retenciones aplicadas a facturas de proveedores.
- **PROVEEDORES**: catálogo de proveedores.
- **NOTA D. DEBITO**: notas de débito de proveedor; al aplicarlas restan del saldo del proveedor.
- **NOTA D. CREDITO**: notas de crédito de proveedor; al aplicarlas suman al saldo del proveedor.
- **GASTOS**: registro de gastos.
Las listas tienen los botones **Vistas**, **Editar**, **Eliminar** y **Nuevo**. Seleccione la fila antes de presionar **Editar** o **Eliminar**; si no lo hace aparece "Seleccionar el Registro...". **Eliminar** pide confirmar "Desea eliminar este Registro...".
Buscar en la lista: en RETENCION, NOTA D. DEBITO, NOTA D. CREDITO y GASTOS escriba en **Buscar por número…** y presione el botón de la lupa o Enter.
<!-- REVISAR: el buscador "Buscar..." de la lista de PROVEEDORES no tiene acción programada en la pantalla; documentarlo cuando funcione -->
Notas: en el teléfono el botón **Guardar** está en la barra inferior y los botones **Buscar** abren la búsqueda en una ventana dentro de la misma pantalla. Lo que ve cada usuario depende de los permisos de su rol.
Ver también: Registrar una retención de proveedor, Crear un proveedor, Registrar una nota de débito de proveedor, Registrar una nota de crédito de proveedor, Registrar un gasto.

## Registrar una retención de proveedor
Ruta: Menú > CXP > RETENCION. La lista se llama **LISTA DE RETENCIONES DE PROVEEDORES**.
1. Presione **Nuevo**. Se abre **Retencion:#**.
2. En la tarjeta **Datos de la retención** indique **Fecha** (arranca en hoy), **Estado** y **Moneda**. En **Proveedor** use **Buscar** (**Limpiar** borra lo elegido). Escriba el número en **Factura** y elija el **Impuesto**.
3. En la tarjeta **Montos** escriba **Monto de Factura** (por ejemplo 1,500.25). **Monto de Retencion** se calcula solo con el porcentaje del impuesto y no se escribe a mano.
4. Opcional: en la tarjeta **Referencias y comentario** complete **Referencia 1**, **Referencia 2** y **Comentario**.
5. Presione **Guardar** (en el teléfono, en la barra inferior).
Mensajes de validación: "Establecer Fecha al Documento", "Seleccione el Proveedor", "Establecer el número de Factura", "El monto no puede ser negativo" y "Establecer Monto de la Factura".
Para modificarla, selecciónela en la lista y presione **Editar**. Arriba tiene **Nuevo**, **Atras**, **Eliminar**, **Imprimir** y **Guardar**. En **Mas** > **Archivos** puede adjuntar documentos.
Notas: la retención no cambia el saldo del proveedor. Al crearla solo está disponible el estado inicial; los demás estados se eligen en la edición.
<!-- REVISAR: uso posterior del monto retenido -->
Ver también: Qué contiene el menú CXP.

## Crear un proveedor
Ruta: Menú > CXP > PROVEEDORES. La lista se llama **LISTA DE PROVEEDORES**.
1. Presione **Nuevo**.
2. En **Informacion**, tarjeta **Datos generales**, escriba al menos uno de **Primer Nombre**, **Segundo Nombre**, **Nombre Legal** o **Nombre Comercial**, y **Identificacion**. Tarjeta **Clasificacion**: revise los combos.
3. En **Referencias.**, tarjeta **Ubicacion y balance**, elija **Pais**, **Departamento** y **Municipio**. **Balance Cordobas** y **Balance Dolares** no se escriben a mano.
4. Opcional, con **Agregar**: **Telefonos.**, **Email.** y **CXC Lineas.**. Confirme con **Aceptar**. Para quitar, marque la fila y presione **Eliminar**. En **Mas** está **Direccion**.
5. Presione **Guardar** (en el teléfono, en la barra inferior).
Mensajes de validación: "Seleccionar el Pais", "Seleccionar el Departamento", "Seleccionar el Municipio", "Escribir la Identificacion", "Escribir el Nombre" y "La linea ya esta configurada".
Si no agrega una línea de crédito, se crea una con los valores predeterminados de su empresa.
Para modificarlo, selecciónelo en la lista y presione **Editar**. Arriba tiene **Atras**, **Eliminar** y **Guardar**. En **CXC Lineas.** aparece también **Editar**, y en **Mas** > **Archivos** puede adjuntar documentos. El proveedor predeterminado del sistema no se elimina: "No es posible eliminar el proveedor, edite el nombre".
<!-- REVISAR: el botón Imprimir de la edición no tiene acción programada -->
<!-- REVISAR: significado de Distancia, No. Dias y No. Dias # en la pestaña Referencias. -->
Ver también: Registrar un gasto.

## Registrar una nota de débito de proveedor
Ruta: Menú > CXP > NOTA D. DEBITO. La lista se llama **LISTA DE NOTAS DE DEBITO DE PROVEEDORES**.
1. Presione **Nuevo**. Se abre **Nota de débito:#**.
2. En la tarjeta **Datos de la nota** indique **Fecha** (arranca en hoy), **Estado**, **Moneda** y **Monto** (por ejemplo 1,500.25). En **Proveedor** use **Buscar** (**Limpiar** borra lo elegido).
3. Opcional: en la tarjeta **Referencias y comentario** complete **Referencia 1**, **Referencia 2**, **Referencia 3** y **Comentario**.
4. Presione **Guardar** (en el teléfono, en la barra inferior). Se abre la nota para editarla.
5. Para que afecte el saldo, cambie **Estado** a APLICADO y presione **Guardar**. Al crearla solo está disponible el estado inicial: APLICADO se elige en la edición.
Efecto: al aplicarla, el **Monto** se resta del saldo del proveedor en la moneda elegida (**Balance Cordobas** o **Balance Dolares**).
Mensajes de validación: "Establecer Fecha al Documento", "El monto no puede ser 0", "El monto no puede ser negativo" y "Seleccione el Proveedor".
Para modificarla, selecciónela en la lista y presione **Editar**. Arriba tiene **Nuevo**, **Atras**, **Eliminar**, **Imprimir** y **Guardar**. En **Mas** > **Archivos** puede adjuntar documentos.
<!-- REVISAR: confirmar que una nota APLICADA no se puede guardar otra vez (volvería a mover el saldo) y que eliminarla no devuelve el saldo -->
Ver también: Registrar una nota de crédito de proveedor, Crear un proveedor.

## Registrar una nota de crédito de proveedor
Ruta: Menú > CXP > NOTA D. CREDITO. La lista se llama **LISTA DE NOTAS DE CREDITO DE PROVEEDORES**.
1. Presione **Nuevo**. Se abre **Nota de crédito:#**.
2. En la tarjeta **Datos de la nota** indique **Fecha** (arranca en hoy), **Estado**, **Moneda** y **Monto** (por ejemplo 1,500.25). En **Proveedor** use **Buscar** (**Limpiar** borra lo elegido). Según la configuración de su empresa, **Proveedor** puede aparecer con otro nombre.
3. Opcional: en la tarjeta **Referencias y comentario** complete **Referencia 1**, **Referencia 2**, **Referencia 3** y **Comentario**.
4. Presione **Guardar** (en el teléfono, en la barra inferior). Se abre la nota para editarla.
5. Para que afecte el saldo, cambie **Estado** a APLICADO y presione **Guardar**. Al crearla solo está disponible el estado inicial: APLICADO se elige en la edición.
Efecto: al aplicarla, el **Monto** se suma al saldo del proveedor en la moneda elegida (**Balance Cordobas** o **Balance Dolares**).
Mensajes de validación: "Establecer Fecha al Documento", "Debe ingresar un monto", "El monto no puede ser 0", "El monto no puede ser negativo" y "Seleccione el proveedor".
Para modificarla, selecciónela en la lista y presione **Editar**. Arriba tiene **Nuevo**, **Atras**, **Eliminar**, **Imprimir** y **Guardar**. En **Mas** > **Archivos** puede adjuntar documentos.
<!-- REVISAR: confirmar que una nota APLICADA no se puede guardar otra vez (volvería a mover el saldo) y que eliminarla no devuelve el saldo -->
Ver también: Registrar una nota de débito de proveedor, Crear un proveedor.

## Qué contiene el menú CAJA
Ruta: Menú > CAJA.
Entre otras, el menú CAJA tiene estas opciones:
- **PROVISION**: provisiones de caja.
- **ING A CAJA** y **EGS A CAJA**: ingresos y egresos de caja.
- **ASISTENCIA**: asistencia de clientes.
- **MEMBRESIAS**: membresías de clientes del gimnasio (está junto a ASISTENCIA).
- **ADM CAJA**: crear y administrar las cajas.
- **ABRIR** y **CERRAR**: apertura y cierre de caja.
Las listas tienen los botones **Vistas**, **Editar**, **Eliminar** y **Nuevo**. Seleccione la fila antes de presionar **Editar** o **Eliminar**; si no lo hace aparece "Seleccionar el Registro...".
Buscar en la lista:
- En ING A CAJA, EGS A CAJA, ASISTENCIA, ABRIR y CERRAR escriba en **Buscar por número…** y presione el botón de la lupa o Enter. No busca mientras escribe.
- En ADM CAJA, **Buscar caja…** filtra la lista mientras escribe.
Notas: en el teléfono el botón **Guardar** está en la barra inferior. Lo que ve cada usuario depende de los permisos de su rol. <!-- REVISAR: el buscador de la lista de PROVISION tiene un defecto conocido sin corregir; documentarlo cuando se corrija -->
Ver también: Abrir caja, Cerrar caja (cierre / arqueo), Ingresos y egresos de caja.

## Abrir caja
Ruta: Menú > CAJA > ABRIR. La lista se llama **LISTA DE APERTURA A CAJA**.
1. Presione **Nuevo**. Se abre **APERTURA:#**.
2. En la tarjeta **Información** indique **Fecha**, **Estado**, **Sucursal**, **Moneda**, **Caja**, **Tipo** y **Categoría**. Opcional: **Referencia 1**, **Referencia 2** y **Referencia 3**.
3. En la tarjeta **Denominaciones** escriba la cantidad de cada denominación. El **Monto** se calcula solo y no se escribe a mano.
4. Opcional: en la tarjeta **Comentario** escriba la **Descripción**.
5. Presione **Guardar** (en el teléfono, en la barra inferior).
Mensajes de validación: "Establecer Fecha al Documento" y "El monto no puede ser 0".
Para modificarla, selecciónela en la lista y presione **Editar**. Arriba tiene **Nuevo**, **Atras**, **Archivos**, **Imprimir**, **Eliminar** y **Guardar**. **Eliminar** pide confirmar "Desea eliminar este Registro...".
<!-- REVISAR: efecto de pasar el Estado a APLICADO; uso de negocio de Tipo, Categoría y Cambio -->
Ver también: Cerrar caja (cierre / arqueo).

## Cerrar caja (cierre / arqueo)
Ruta: Menú > CAJA > CERRAR. La lista se llama **LISTA DE CIERRE DE CAJA**.
1. Presione **Nuevo**. Se abre **CIERRE:#**.
2. En la tarjeta **Información** indique **Fecha**, **Estado**, **Sucursal**, **Moneda**, **Caja**, **Tipo** y **Categoría**. Opcional: **Referencia 1**, **Referencia 2** y **Referencia 3**.
3. En la tarjeta **Denominaciones** escriba la cantidad contada de cada denominación. El **Monto** se calcula solo y no se escribe a mano.
4. Opcional: en la tarjeta **Comentario** escriba la **Descripción**.
5. Presione **Guardar** (en el teléfono, en la barra inferior).
Mensajes de validación: "Establecer Fecha al Documento" y "El monto no puede ser 0".
Para modificarlo, selecciónelo en la lista y presione **Editar**. Arriba tiene **Nuevo**, **Atras**, **Archivos**, **Imprimir**, **Eliminar** y **Guardar**. **Eliminar** pide confirmar "Desea eliminar este Registro...".
Para revisar lo cobrado use CAJA > REPORTES (abonos, resumen de abonos, cierre de operaciones).
<!-- REVISAR: efecto de pasar el Estado a APLICADO; uso de negocio de Tipo, Categoría y Cambio -->
Ver también: Abrir caja.

## Ingresos y egresos de caja
Ruta: Menú > CAJA > ING A CAJA o CAJA > EGS A CAJA. Las listas se llaman **LISTA DE INGRESOS A CAJA** y **LISTA DE EGRESOS A CAJA**.
1. Presione **Nuevo**. Se abre **INGRESO:#** o **EGRESO:#**.
2. En la tarjeta **Información** indique **Fecha**, **Estado**, **Sucursal**, **Moneda**, **Caja**, **Tipo** y **Categoría**. Opcional: **Referencia 1**, **Referencia 2** y **Referencia 3**.
3. Indique el monto según el **Tipo**:
   - En un ingreso con **Tipo** Apertura, o un egreso con **Tipo** Cierre, aparece la tarjeta **Denominaciones**: escriba las cantidades y el **Monto** se calcula solo.
   - Con otro **Tipo** esa tarjeta se oculta y usted escribe el **Monto** a mano.
4. Opcional: en la tarjeta **Comentario** escriba la **Descripción**.
5. Presione **Guardar** (en el teléfono, en la barra inferior).
Mensajes de validación: "Establecer Fecha al Documento" y "El monto no puede ser 0".
Para modificarlo, selecciónelo en la lista y presione **Editar**. Arriba tiene **Nuevo**, **Atras**, **Archivos**, **Imprimir**, **Eliminar** y **Guardar**. **Eliminar** pide confirmar "Desea eliminar este Registro...".
<!-- REVISAR: efecto de pasar el Estado a APLICADO; uso de negocio de Categoría y Cambio -->

## Crear o administrar cajas (ADM CAJA)
Ruta: Menú > CAJA > ADM CAJA. La lista se llama **LISTA DE CAJAS**.
1. Presione **Nuevo**. Se abre **CAJA: #**.
2. En la tarjeta **Información** complete **Nombre de Caja**, **Estado** y **Descripción de Caja**.
3. Presione **Guardar** (en el teléfono, en la barra inferior).
Mensajes de validación: "Nombre de la caja no puede estar vacío" y "Descripción de la caja no puede estar vacía".
Para modificarla, selecciónela en la lista y presione **Editar**. Arriba tiene **Nuevo**, **Atras**, **Eliminar** y **Guardar**. **Eliminar** pide confirmar "Desea eliminar este Registro...".
Para encontrar una caja escriba en **Buscar caja…**: la lista se filtra mientras escribe.

## Registrar una provisión de caja
Ruta: Menú > CAJA > PROVISION. La lista se llama **LISTA DE PROVISIONES**.
1. Presione **Nuevo**. Se abre **PROVISION:#**.
2. En la tarjeta **Información** indique **Fecha** y **Estado**.
3. En la tarjeta **Referencias** complete **Persona Ref.**, **ID Persona Ref.** y **Referencia**.
4. Opcional: en la tarjeta **Comentario** escriba la **Descripción**.
5. En la tarjeta **Detalle** presione **Agregar documento** y elíjalo en la búsqueda. Solo se admite un documento. Revise el monto en la columna **Provisión**.
6. En la tarjeta **Pago** escriba **Ingreso**; se muestran **Total** y **Cambio**.
7. Presione **Guardar** (en el teléfono, en la barra inferior).
Quitar un documento: use el botón de quitar de su fila, o en la computadora márquelo y presione **Quitar marcados**.
Mensajes de validación:
- "Establecer Fecha al Documento" / "Seleccionar documento".
- "El Documento no puede tener mas de un item" / "El Documento ya esta agregado".
Para modificarla, selecciónela en la lista y presione **Editar**. Arriba tiene **Atras**, **Archivos**, **Eliminar** y **Guardar**. En la edición los campos se llaman **Cliente Ref.** e **ID Cliente Ref.**, y además se muestra **Cliente**.
<!-- REVISAR: para qué sirve la provisión, qué documentos se eligen y efecto de pasar el Estado a APLICADO; buscador de la lista con defecto conocido sin corregir -->

## Registrar la asistencia de un cliente
Ruta: Menú > CAJA > ASISTENCIA. La lista se llama **LISTA DE ASISTENCIA**.
1. Presione **Nuevo**. Se abre **ASISTENCIA:#**.
2. En la tarjeta **Datos del registro** (a la derecha; en el teléfono, debajo del cliente) indique **Fecha**, **Prioridad** y **Estado**.
3. Indique el cliente: en la tarjeta **Cliente** presione **Buscar cliente** o **Leer huella** y pida que coloque el dedo en el lector. Con **Limpiar** borra lo elegido. Debajo de los botones se indica si el lector está activo (**Lector de huella activo**) o si el registro es manual.
4. Revise los indicadores **Solvencia**, **Próximo pago**, **Días próx. pago** y **Vencimiento**. La tarjeta del cliente se pinta de verde si está solvente y de rojo si tiene mora o no se puede registrar.
5. Presione **Guardar** (en el teléfono, en la barra inferior).
Mensajes:
- "Establecer Fecha al Documento" / "Seleccione el cliente".
- "Cliente no encontrado" / "Cliente sin membresia" / "Cliente con Mora".
Para modificarla, selecciónela en la lista y presione **Editar**. Arriba tiene **Nuevo**, **Nuevo e Imprimir**, **Atras**, el menú **Imprimir** (**Imprimir preview** e **Imprimir direct**), **Eliminar** y **Guardar**. En la edición no aparece **Huella**.
Notas: así funciona la asistencia cuando la solvencia sale del crédito del cliente (configuración por defecto). Si su empresa trabaja con membresías de gimnasio, la pantalla cambia: vea "Registrar la asistencia de un cliente con membresía (gimnasio)".
<!-- REVISAR: funcionamiento de Huella y del sensor; significado de Solvencia; efecto de pasar el Estado a APLICADO; si "Cliente con Mora" impide guardar -->
Ver también: Registrar la asistencia de un colaborador; Registrar la asistencia de un cliente con membresía (gimnasio).

## Registrar una membresía de gimnasio (nueva membresía)
Ruta: Menú > CAJA > MEMBRESIAS (junto a ASISTENCIA). La lista se llama **LISTA DE MEMBRESIAS**.
1. Presione **Nueva**. Se abre **MEMBRESÍA**.
2. En **Pagador** (quien paga) escriba nombre, código, cédula o teléfono y elija al cliente. El botón de lupa abre la búsqueda avanzada. Si ya paga otras membresías se muestran en **Membresías que paga**.
3. En **Beneficiario** (quien asiste) marque **Mismo que el pagador** o busque al familiar o socio. Un pagador puede pagar varias membresías (por ejemplo, la de 3 familiares).
4. En **Clase** toque el cuadro de color de la clase: DEFAULT, GYM o TALLER (viene marcada DEFAULT). En **Tipo de membresía** toque el cuadro del plan: Diario, Semanal, Quincenal, Mensual o Anual. El tipo es también la frecuencia de pago y sugiere el precio del producto.
5. Revise **Monto por periodo** y **Moneda**; indique **Fecha de la membresía** y, si desea, **Fecha de pago (pagado hasta)** (vacía: se hereda del plan actual o queda igual a la fecha de la membresía; no puede ser menor a la fecha de la membresía) y **Nota**.
6. Presione **Guardar** (en el teléfono, en la barra inferior). Aparece "Membresía #N registrada" con **Pagado hasta**; puede presionar **Ver** o **Nueva**.
Notas: no se cobra al guardar. La primera factura se genera en la primera asistencia del beneficiario. Si el beneficiario ya tiene una membresía vigente, la pantalla avisa que es un cambio de plan. Al guardar, todas las membresías anteriores del beneficiario con el mismo pagador quedan ANULADAS.
Mensajes: "EL PAGADOR ES OBLIGATORIO", "EL BENEFICIARIO ES OBLIGATORIO", "LA CLASE DE MEMBRESIA ES OBLIGATORIA", "EL TIPO DE MEMBRESIA ES OBLIGATORIO", "EL MONTO DE LA MEMBRESIA DEBE SER MAYOR A 0", "No hay tipos de membresía configurados.".
Ver también: Cambiar el plan de una membresía de gimnasio; Registrar la asistencia de un cliente con membresía (gimnasio).

## Ver la lista de membresías y el estado de una membresía
Ruta: Menú > CAJA > MEMBRESIAS.
1. La lista muestra solo las membresías APLICADAS (vigentes): número, fecha, código del cliente (beneficiario), beneficiario, pagador, monto, pagado hasta y última asistencia. Las ANULADAS y REGISTRADAS no aparecen. Para buscar escriba en **Buscar por número…** y presione la lupa o Enter.
2. Seleccione la fila y presione **Ver**.
3. Arriba se ve el estado: **AL DÍA** (pagado hasta una fecha), **LE TOCA PAGO** (monto y aviso de que la próxima asistencia genera una factura de crédito al pagador) o **NO VIGENTE** (con el enlace **Ver la membresía vigente**).
4. Si el pagador tiene facturas vencidas aparece "El pagador tiene N factura(s) vencida(s)…".
5. También se muestran **Pagador**, **Beneficiario**, **Tipo**, **Monto por periodo**, **Pagado hasta**, **Última asistencia**, **Última factura** (botón **Ver factura**) y **Plan anterior** (botón **Ver plan anterior**).
6. En **Fechas y estado del documento** puede modificar la **Fecha de la membresía** y la **Fecha de pago (pagado hasta)** y presionar **Guardar**. La próxima factura se genera en la primera asistencia desde la fecha de pago, o antes con el botón **Generar cobro** (cobro anticipado).
Estados de la membresía: REGISTRADA, APLICADA y ANULADA. La membresía vigente de un beneficiario es la última APLICADA.
7. Para avisar o cobrar al cliente por WhatsApp presione **Enviar notificación** (en la lista, **Notificar** en la fila).
<!-- REVISAR: nombres exactos de las columnas de la LISTA DE MEMBRESIAS (salen de la vista de lista configurada en la BD) -->
Ver también: Anular o eliminar una membresía de gimnasio; Enviar una notificación de WhatsApp a un cliente con membresía (cobro manual).

## Cambiar el plan de una membresía de gimnasio
Ruta: Menú > CAJA > MEMBRESIAS > seleccione la membresía > **Ver**.
1. Presione **Cambiar plan**. Se abre **MEMBRESÍA** con el pagador y el beneficiario ya elegidos.
2. Elija el nuevo **Tipo de membresía** y revise **Monto por periodo**.
3. Si lo necesita, ajuste **Fecha de la membresía** y **Fecha de pago (pagado hasta)**.
4. Presione **Guardar**. Aparece "Cambio de plan: las membresías anteriores quedaron ANULADAS."
Cómo se respeta lo ya pagado: si deja vacía la fecha de pago, la nueva membresía hereda la fecha **Pagado hasta** de la anterior. Ejemplo: pagó mensual hasta el día 10 y pasa a semanal; el primer cobro semanal es el día 10.
La membresía anterior y cualquier otra no anulada del mismo beneficiario y pagador quedan ANULADAS; la anterior se puede consultar desde **Ver plan anterior**.
Ver también: Registrar una membresía de gimnasio (nueva membresía).

## Generar cobro anticipado de una membresía (pago por adelantado)
Ruta: Menú > CAJA > MEMBRESIAS > seleccione la membresía > **Ver**.
Sirve para cobrar por adelantado a los clientes que pagan antes de asistir, sin esperar a la asistencia.
1. Presione el botón verde **Generar cobro** (en el teléfono, **Cobro** en la barra inferior). Solo aparece si es la membresía vigente del beneficiario.
2. En la ventana **Generar cobro** indique **Periodos a cobrar** (de 1 a 12; viene 1). La **Fecha de la factura** es la de hoy y no se puede cambiar.
3. Revise el resumen: **Factura a nombre de** (el pagador), **Periodo desde**, **Periodo hasta**, **Pagado hasta actual** (dice "(le toca pago)" si ya le toca pagar), **Nuevo pagado hasta** y **Monto total** (con varios periodos muestra, por ejemplo, "(3 x 500.00)").
4. Presione **Generar cobro** (o **Cancelar** para salir sin cobrar).
5. posMe crea una sola factura de crédito a nombre del pagador (la cantidad es el número de periodos), igual a la que genera la asistencia, y adelanta el **Pagado hasta** (próxima fecha de pago). La pantalla se recarga y la nueva factura aparece en **Última factura**.
6. Registre el pago del cliente en ABONOS (ver "Registrar un abono de un cliente").
Desde qué fecha se cobra: si está al día, desde la fecha Pagado hasta actual; si ya le toca pago, desde hoy (igual que la asistencia). En los planes mensuales y anuales se conserva el día de inicio.
Mientras esté al día, las siguientes asistencias no generan factura.
Ver también: Cobro anticipado de membresía: avisos, restricciones y anulación.

## Cobro anticipado de membresía: avisos, restricciones y anulación
Ruta: Menú > CAJA > MEMBRESIAS > **Ver** > **Generar cobro**.
Avisos y restricciones:
- Si ya existe una factura activa para ese periodo, la ventana muestra "Ya existe una factura activa para el periodo que inicia el …" y no deja generar el cobro.
- Si el pagador tiene facturas vencidas se muestra un aviso, pero sí permite cobrar.
- No se puede si el ciclo contable está cerrado ("EL DOCUMENTO NO PUEDE INGRESAR, EL CICLO CONTABLE ESTA CERRADO").
- Solo se cobra a la membresía vigente ("SOLO SE PUEDE GENERAR COBRO A LA MEMBRESIA VIGENTE DEL BENEFICIARIO") y se necesita permiso para editar membresías.
Anular un cobro anticipado:
1. Anule la factura desde facturación (ver "Anular una factura").
2. El **Pagado hasta** NO se devuelve solo: abra la membresía con **Ver**, corrija la **Fecha de pago (pagado hasta)** en **Fechas y estado del documento** y presione **Guardar**.
Asistencias: después de un cobro anticipado, una asistencia anterior que generó factura ya no se puede eliminar; solo se elimina la última asistencia facturada de la membresía.
Ver también: Generar cobro anticipado de una membresía (pago por adelantado); Anular una asistencia que generó factura de membresía.

## Anular o eliminar una membresía de gimnasio
Ruta: Menú > CAJA > MEMBRESIAS.
1. Eliminar: seleccione la membresía y presione **Eliminar** (en la lista o dentro de la membresía) y confirme "¿Desea eliminar esta membresía?". Solo se puede eliminar si nunca generó una factura.
2. Anular (dar de baja): abra la membresía con **Ver**, cambie el estado del documento a ANULADA y presione **Guardar**.
Notas: para cambiar de plan no la anule; use **Cambiar plan**, que anula la anterior y conserva lo pagado.
<!-- REVISAR: mensaje exacto que se muestra al intentar eliminar una membresía que ya tiene facturas -->
Ver también: Cambiar el plan de una membresía de gimnasio.

## Registrar la asistencia de un cliente con membresía (gimnasio)
Ruta: Menú > CAJA > ASISTENCIA > **Nuevo**. Aplica cuando la empresa está configurada para tomar la solvencia de las membresías.
1. Busque al **Beneficiario** (la persona que llega) con **Buscar beneficiario** o con **Leer huella**.
2. La pantalla muestra una tarjeta grande:
   - **AL DÍA**: pagado hasta una fecha (días restantes). El botón dice **Registrar**.
   - **LE TOCA PAGO**: monto y pagador. El botón cambia a **Registrar y facturar**.
   - **SIN MEMBRESÍA**: use el enlace **Crear membresía**.
3. Revise la tarjeta **Membresía vigente** (membresía, tipo, monto, quién paga, pagado hasta, última asistencia y última factura).
4. Presione **Registrar** o **Registrar y facturar**. Aparece "Asistencia registrada" o "Asistencia registrada y factura generada", con **Ver factura**, **Ver asistencia** y **Siguiente cliente**. Luego, según la configuración de impresión automática de su empresa, la pantalla vuelve sola a una asistencia **Nueva** en blanco (a los 3 segundos, o 6 si se generó factura) o abre la asistencia recién guardada.
Solvencia: sale de las cuotas de crédito del pagador, no de la fecha "pagado hasta". Es **SI** solo si no debe ninguna cuota que venza hoy o antes; si la factura de la membresía vence hoy (sin días de gracia) y no se ha pagado, la asistencia queda con solvencia **NO** hasta que se registre el abono. Se ve en los indicadores **Solvencia** (verde SI / rojo NO), **Próximo pago**, **Días próx. pago** y **Vencimiento**, tanto al registrar como al abrir una asistencia guardada; después de registrar, la tarjeta del resultado indica "Solvente: SI (sin deuda pendiente)" o "Solvente: NO · debe …".
Mora: si el pagador tiene facturas vencidas se muestra un aviso; según la configuración de su empresa también se bloquea el ingreso ("El pagador tiene facturas vencidas, no se permite el ingreso").
Clientes antiguos: quienes tenían la membresía como un crédito a 1 año aparecen SIN MEMBRESÍA; regístreles una membresía nueva en MEMBRESIAS.
<!-- REVISAR: lectura por código QR en la asistencia (no se encontró en la pantalla) -->
Ver también: Factura de crédito de la membresía al registrar la asistencia; Anular una asistencia que generó factura de membresía.

## Factura de crédito de la membresía al registrar la asistencia
Ruta: Menú > CAJA > ASISTENCIA (con membresías de gimnasio).
1. Si al beneficiario le toca pago, al registrar la asistencia posMe crea sola una factura de crédito de una sola cuota a nombre del PAGADOR, por el monto de la membresía.
2. La factura vence ese día, más los días de gracia que tenga configurados su empresa.
3. La pantalla muestra "Factura de crédito #N generada" con el pagador y el monto, y el botón **Ver factura**.
4. El cliente la paga en caja con un abono (ver "Registrar un abono de un cliente").
Reglas:
- El primer cobro es el día de la primera llegada. Si el cliente no llega varios períodos, el día que regresa se genera una sola factura desde ese día; no se cobran los períodos no usados.
- Varias asistencias el mismo día no generan facturas repetidas.
- Si la misma membresía ya tiene una factura pendiente de pago, la asistencia no genera otra. Si se crea una membresía nueva (otro número), esa sí genera su propia factura cuando le toque pago. La pantalla indica el número de la factura pendiente; la siguiente se genera cuando esa esté pagada y le toque pago.
- La factura guarda en sus referencias la membresía, el beneficiario y el período cubierto.
- Si la factura no se puede crear, la asistencia NO se registra y se muestra el error. Ejemplos: "EL CLIENTE NO TIENE LINEA DE CREDITO", "LA LINEA DE CREDITO NO TIENE SALDO SUFICIENTE", falta de configuración del producto o del tipo de factura.
Ver también: Crear una línea de crédito; Parámetros de la empresa: Membresías de gimnasio; Generar cobro anticipado de una membresía (pago por adelantado).

## Anular una asistencia que generó factura de membresía
Ruta: Menú > CAJA > ASISTENCIA > seleccione la asistencia > **Eliminar**.
1. Al eliminar una asistencia que generó factura, posMe también ANULA esa factura y devuelve la membresía a la fecha **Pagado hasta** que tenía antes.
2. La asistencia muestra en su edición la factura generada (**Ver factura**), el cambio de **Pagado hasta** y la membresía (**Ver membresía**).
Restricciones:
- Solo se puede con la última asistencia facturada de la membresía ("SOLO SE PUEDE ANULAR LA ULTIMA ASISTENCIA FACTURADA DE LA MEMBRESIA").
- No se puede si la factura ya tiene abonos ("Factura con abonos y balance mayor que 1"), ni si el ciclo contable está cerrado.
Ver también: Registrar la asistencia de un cliente con membresía (gimnasio).

## Recordatorios de WhatsApp de membresías de gimnasio: qué avisan y a quién
Ruta: no tiene pantalla; es un proceso automático diario (solo en gimnasios que registran la asistencia por membresía).
posMe envía por WhatsApp tres tipos de recordatorio:
- Membresía por vencer: el **Pagado hasta** vence hoy o en los próximos días (por defecto 1 día antes).
- Membresía vencida sin asistencia: ya venció y el beneficiario no ha vuelto a asistir; se avisa hasta cierto número de días después (por defecto 7).
- Factura de membresía con saldo vencido: se repite cada cierto número de días (por defecto 3).
A quién: por defecto al pagador; según la configuración de su empresa también puede ir al beneficiario o a ambos. Si un pagador paga varias membresías recibe un solo mensaje por tipo de aviso, con el detalle de sus beneficiarios.
Viene apagado: lo activa el equipo de soporte de posMe.
Ver también: Recordatorios de WhatsApp de membresías: reglas de envío y cobranza por cuotas; Parámetros de la empresa: Recordatorios de WhatsApp de membresías; Cambiar el texto de los recordatorios de WhatsApp de membresías.

## Recordatorios de WhatsApp de membresías: reglas de envío y cobranza por cuotas
Ruta: no tiene pantalla; proceso automático diario de recordatorios por WhatsApp.
Reglas:
- Solo se envía a clientes que tienen marcada **Permite cobro por whatsapp** en su ficha (CXC > CLIENTES) y un teléfono válido.
- Nunca se envían dos recordatorios iguales el mismo día, ni más de cierto número por período pagado (por defecto 2). Cuando el cliente asiste y se factura el nuevo período, el conteo empieza de nuevo.
- Se envía solo los días configurados (por defecto de lunes a sábado) y con un máximo de mensajes por ejecución (por defecto 50).
- Los mensajes pasan por la cola de envío de WhatsApp, como los demás avisos automáticos.
- Existe un modo de prueba que calcula a quién se enviaría sin enviar nada.
Cobranza por cuotas: en las empresas que no usan membresías, el recordatorio de cobro por cuotas ahora llega a todos los clientes con **Permite cobro por whatsapp** marcado (antes solo llegaba a 2).
<!-- REVISAR: ruta exacta de la ficha del cliente donde se marca "Permite cobro por whatsapp" (etiqueta configurable por tipo de empresa) -->
Ver también: Recordatorios de WhatsApp de membresías de gimnasio: qué avisan y a quién; Avisos automáticos por WhatsApp: cuándo llegan (cola de envío).

## Cambiar el texto de los recordatorios de WhatsApp de membresías
Ruta: Menú > SEGURIDAD > CONFIGURACIONES > sección **Plantillas**.
1. En **Buscar** escriba app_notification o gymMembershipReminder. Si la tarjeta no aparece, presione **Llenar valores no existentes** y búsquela entre las marcadas **Nuevo (demo)**.
2. Edite la tarjeta del aviso: gymMembershipReminderTemplate_A (por vencer), gymMembershipReminderTemplate_B (vencida sin asistencia), gymMembershipReminderTemplate_C (factura con saldo) o gymCollectionReminderTemplate (cobranza por cuotas).
3. Presione **Guardar** en esa tarjeta.
Marcadores que posMe reemplaza en el texto: {nombre}, {codigo} (código de cliente), {empresa}, {beneficiarios}, {tipo} (de membresía), {fecha}, {monto}, {moneda}, {saldo}, {facturas} y {detalle}.
Notas: si su empresa no tiene plantilla propia se usa la de demo y, si tampoco existe, un texto por defecto. Si la empresa envía con una plantilla aprobada de Meta, el texto lo define esa plantilla.
<!-- REVISAR: confirmar que la seccion Plantillas permite guardar emojis (los textos de NJ GYM los usan) -->
Ver también: Editar las plantillas de impresión de la empresa (sección Plantillas).

## Enviar una notificación de WhatsApp a un cliente con membresía (cobro manual)
Ruta: Menú > CAJA > MEMBRESIAS.
Sirve para avisar o cobrar por WhatsApp en el momento, sin esperar los recordatorios automáticos.
1. En la lista presione **Notificar** en la fila de la membresía (columna **Notificar**), o ábrala con **Ver** y presione **Enviar notificación** (en el teléfono, **Notificar** en la barra inferior).
2. Se abre la ventana **Enviar notificación**. En **Destinatario** elija el PAGADOR o el BENEFICIARIO (muestra nombre y código). Viene elegido el que indica la configuración de su empresa; si la membresía tiene facturas con cuotas vencidas, viene el pagador.
3. Revise el **Teléfono WhatsApp**: se llena con el teléfono del cliente; puede corregirlo o escribirlo si no tiene.
4. Revise el **Mensaje**: viene un mensaje de cobro sugerido; puede usarlo tal cual o redactar otro.
5. Presione **Enviar** (o **Cancelar**). El mensaje sale en ese momento por el WhatsApp de su empresa, la ventana se cierra y aparece "Notificación enviada al" seguido del teléfono. Si falla, muestra el error.
Avisos de la ventana:
- "El cliente no tiene un teléfono válido registrado; escríbalo para enviar."
- "El cliente no tiene marcado que acepta cobro por WhatsApp. El mensaje se enviará igual."
- "Escriba el teléfono del destinatario" o "Escriba el mensaje a enviar" si deja vacío alguno.
Notas: este envío manual no cuenta para los recordatorios automáticos ni los afecta.
<!-- REVISAR: la columna Notificar de la LISTA DE MEMBRESIAS solo aparece en las empresas donde soporte la agregó a la vista de la lista -->
Ver también: Mensaje sugerido de la notificación de membresía y cómo cambiarlo; Recordatorios de WhatsApp de membresías de gimnasio: qué avisan y a quién.

## Mensaje sugerido de la notificación de membresía y cómo cambiarlo
Ruta: Menú > CAJA > MEMBRESIAS > **Notificar** o **Enviar notificación**.
1. El mensaje sugerido depende del estado de la membresía: por vencer, vencida, o con saldo vencido (con el detalle de las facturas y el saldo).
2. Si cambia el **Destinatario** y no había modificado el mensaje, el mensaje se vuelve a armar con el nombre del nuevo destinatario. Si ya lo había redactado, se conserva su texto.
3. Para volver al texto sugerido presione el enlace **Restaurar mensaje sugerido**.
Cambiar el texto sugerido: se configura por tipo de empresa en la plantilla gymMembershipNotificationTemplate de la pantalla de membresías (app_sales_membership). Si no existe, posMe usa un texto por defecto. Solicítelo al equipo de soporte de posMe.
Marcadores que posMe reemplaza: {nombre}, {codigo} (código de cliente), {empresa}, {membresia} (número de la membresía), {beneficiarios}, {tipo} (de membresía), {fecha}, {monto}, {saldo}, {facturas} y {detalle}.
<!-- REVISAR: confirmar si esta plantilla se puede editar desde SEGURIDAD > CONFIGURACIONES > sección Plantillas -->
Ver también: Enviar una notificación de WhatsApp a un cliente con membresía (cobro manual); Cambiar el texto de los recordatorios de WhatsApp de membresías.

## Qué es el cronograma de trabajo y el expediente (plan, expediente clínico, plan de mantenimiento)
Ruta: Menú > VENTAS > CRONOGRAMA y Menú > VENTAS > EXPEDIENTE (aparecen junto a MEMBRESIAS, en el mismo menú).
- **CRONOGRAMA**: plan de trabajo con una agenda de actividades (fecha, hora, tareas, resultado y productos a suministrar) para un cliente, empleado, proveedor o activo fijo. Sirve para un plan nutricional, un tratamiento médico, un servicio técnico o el mantenimiento de un vehículo.
- **EXPEDIENTE**: historial de todos los cronogramas de una misma persona o activo, con sus resultados o diagnósticos y los productos suministrados.
Nombres en pantalla: según la configuración de su empresa, los textos cambian. Ejemplos: "Plan nutricional" en lugar de Cronograma, "Expediente clínico" o "Historial del vehículo" en lugar de Expediente, "Paciente" en lugar de Entidad, "Diagnóstico" en lugar de Resultado / Diagnóstico, "Indicaciones" en lugar de Tareas. En este manual se usan los nombres por defecto.
Notas: el cronograma no mueve inventario ni genera facturas; los productos son solo una lista de lo que se debe suministrar. Lo que ve cada usuario depende de los permisos de su rol.
<!-- REVISAR: el menú se crea copiando la ubicación de MEMBRESIAS; en otras secciones MEMBRESIAS aparece en CAJA. Confirmar el menú padre real (VENTAS o CAJA) -->
Ver también: Crear un cronograma de trabajo; Ver el expediente de un cliente, paciente o activo.

## Ver la lista de cronogramas (buscar, ver o eliminar un cronograma)
Ruta: Menú > VENTAS > CRONOGRAMA. La lista se llama **LISTA DE CRONOGRAMAS**.
1. Para buscar escriba el código (empieza con CRO) en **Buscar por número…** y presione la lupa o Enter.
2. Para abrir uno, seleccione la fila y presione **Ver**.
3. Para crear uno presione **Nuevo**.
4. Para eliminar, seleccione la fila, presione **Eliminar** y confirme "¿Desea eliminar este cronograma?". Aparece "Cronograma eliminado".
5. El botón **Expediente** abre el expediente (historial) de una persona o activo.
Restricciones: solo se puede eliminar un cronograma en estado DETENIDO. Si no seleccionó una fila aparece "Seleccionar el Registro...".
<!-- REVISAR: columnas exactas de la LISTA DE CRONOGRAMAS (salen de la vista de lista configurada en la BD) y formato exacto del código CRO -->
Ver también: Estados del cronograma: DETENIDO, EN PROGRESO y FINALIZADO.

## Crear un cronograma de trabajo
Ruta: Menú > VENTAS > CRONOGRAMA > **Nuevo**.
1. **Código**: lo pone posMe al guardar (empieza con CRO).
2. Indique **Fecha** y **Estado** (al crear, normalmente DETENIDO) y escriba el **Título** (obligatorio).
3. En **Entidad** toque el cuadro de color del tipo: **Cliente**, **Empleado**, **Proveedor** o **Activo fijo**. Presione **Buscar** y elija la persona o el activo en la ventana de búsqueda. Para cambiarlo presione **Cambiar**.
4. En **Tipo** toque el cuadro de color: NUTRICION, MEDICINA, TECNICO, TALLER o MANTENIMIENTO (obligatorio).
5. Si desea, elija **Clasificación** (A, B o C) y **Prioridad** (ALTA o BAJA), y escriba **Objetivo**, **Proceso**, **Descripción** y **Comentario**.
6. Agregue las actividades en la **Agenda** (vea "Agregar una actividad a la agenda del cronograma").
7. Presione **Guardar** (en el teléfono, en la barra inferior). Aparece "Cronograma #CRO… guardado".
Mensajes: "Indique el título", "Seleccione el estado", "Seleccione cliente" (o el tipo elegido), "Seleccione el tipo", "N actividad(es) de la agenda tienen datos incompletos (marcadas en rojo)", "No hay tipos configurados.".
Notas: los tipos, clasificaciones y prioridades salen de los catálogos de su empresa. Para empezar desde un modelo use **Cargar plantilla**.
Ver también: Reutilizar un cronograma: guardarlo como plantilla y cargarlo; Estados del cronograma: DETENIDO, EN PROGRESO y FINALIZADO.

## Estados del cronograma: DETENIDO, EN PROGRESO y FINALIZADO
Ruta: Menú > VENTAS > CRONOGRAMA > seleccione el cronograma > **Ver** > campo **Estado**.
- **DETENIDO**: estado inicial. Se puede modificar todo y se puede eliminar.
- **EN PROGRESO**: se puede modificar, pero ya no se puede eliminar.
- **FINALIZADO**: solo lectura. No se puede modificar ni eliminar; desaparecen **Guardar**, **Cargar plantilla** y **Agregar**, y en cada actividad el botón dice **Ver**.
Cambios permitidos: de DETENIDO a EN PROGRESO y al revés; de DETENIDO o EN PROGRESO a FINALIZADO. Un cronograma FINALIZADO no se puede reabrir.
Para cambiar el estado elija el nuevo en **Estado** y presione **Guardar**.
Notas: el estado del cronograma es distinto del estado de cada actividad de la agenda (PENDIENTE, ENTREGADO o VENCIDO).
Ver también: Una actividad del cronograma aparece VENCIDO.

## Agregar una actividad a la agenda del cronograma
Ruta: Menú > VENTAS > CRONOGRAMA > **Nuevo** o **Ver** > tarjeta **Agenda**.
1. Presione **Agregar** (o **Agregar actividad** si la agenda está vacía). En la vista **Calendario**, si tocó un día, la actividad se propone en ese día.
2. Indique **Fecha** y **Hora** (viene 08:00) y el **Estado** de la actividad: PENDIENTE (viene marcado), ENTREGADO o VENCIDO.
3. Escriba el **Objetivo** o las **Tareas** (al menos uno de los dos).
4. Si ya se realizó, escriba el **Resultado / Diagnóstico** y los **Comentarios**.
5. Si la actividad lleva productos, agréguelos en **Productos a suministrar** (vea "Agregar productos a una actividad del cronograma").
6. Presione **Aceptar**. Con **Cancelar** o **Cerrar** sale sin agregarla.
7. Presione **Guardar** en el cronograma para que los cambios queden grabados.
Mensajes: "Indique la fecha de la actividad", "Indique la hora de la actividad (HH:MM)", "Seleccione el estado de la actividad", "Indique el objetivo o las tareas".
Notas: la agenda se ordena por fecha y hora. Cada actividad se ve con un color según su estado.
Ver también: Editar, duplicar o eliminar actividades del cronograma; Una actividad del cronograma aparece VENCIDO.

## Agregar productos a una actividad del cronograma
Ruta: Menú > VENTAS > CRONOGRAMA > abra la actividad (**Agregar** o **Editar**) > sección **Productos a suministrar**.
1. Presione **Agregar producto** y elija los productos en la ventana de búsqueda.
2. Escriba la **Cantidad** de cada producto (debe ser mayor que 0).
3. Para quitar un producto presione la **X** de su fila (**Quitar**).
4. Presione **Aceptar** y luego **Guardar** en el cronograma.
Mensajes: "La cantidad de cada producto debe ser mayor que 0", "N producto(s) ya estaban en la actividad" (no se repiten), "Sin productos para esta actividad.".
Notas: los productos no salen del inventario ni se facturan; son la lista de lo que se debe entregar o usar (por ejemplo suplementos, medicamentos o repuestos). El total por producto se ve en el expediente, pestaña **Productos suministrados**.
Ver también: Ver el expediente de un cliente, paciente o activo.

## Editar, duplicar o eliminar actividades del cronograma
Ruta: Menú > VENTAS > CRONOGRAMA > **Ver** > tarjeta **Agenda**.
- **Editar**: abre la actividad para cambiarla; luego **Aceptar**.
- **Duplicar**: crea una copia de la actividad con estado PENDIENTE y sin resultado. Cambie la fecha y presione **Aceptar**. Útil para actividades que se repiten.
- **Eliminar**: confirme "¿Eliminar la actividad del …?".
Después de cualquier cambio presione **Guardar** en el cronograma.
Buscar actividades: en **Buscar** escriba parte del objetivo, tareas o producto; filtre por **Estado** (Todos, PENDIENTE, ENTREGADO, VENCIDO) o por fechas con **Desde** y **Hasta**. Si nada coincide aparece "Ninguna actividad coincide con los filtros.".
Vista **Lista** o **Calendario**: el calendario muestra el mes con un punto de color por actividad (Pendiente, Entregado, Vencido). Cambie de mes con las flechas **Mes anterior** y **Mes siguiente**; toque un día para ver solo sus actividades y **ver todo el mes** para quitar el filtro.
Restricciones: en un cronograma FINALIZADO solo se pueden consultar (botón **Ver**).

## Una actividad del cronograma aparece VENCIDO
Ruta: Menú > VENTAS > CRONOGRAMA > **Ver** > tarjeta **Agenda**.
posMe muestra VENCIDO automáticamente cuando una actividad sigue en PENDIENTE y su fecha y hora ya pasaron. Nadie tiene que cambiarla a mano y la pantalla lo revisa cada minuto.
Cómo quitar el VENCIDO:
1. Si la actividad ya se realizó, presione **Editar**, cambie el **Estado** a ENTREGADO, escriba el **Resultado / Diagnóstico** y presione **Aceptar**.
2. Si se va a realizar otro día, cambie la **Fecha** u **Hora** a una futura.
3. Presione **Guardar** en el cronograma.
Notas: en el expediente las actividades vencidas se cuentan en **Vencidas** (no en **Pendientes**).
Ver también: Agregar una actividad a la agenda del cronograma; Ver el expediente de un cliente, paciente o activo.

## Reutilizar un cronograma: guardarlo como plantilla y cargarlo
Ruta: Menú > VENTAS > CRONOGRAMA.
Guardar como plantilla:
1. Cree o abra el cronograma modelo, marque **Es plantilla** y presione **Guardar**. Arriba se ve la etiqueta **Plantilla**.
Cargar una plantilla en otro cronograma:
1. En un cronograma nuevo o editable presione **Cargar plantilla**.
2. Escriba en **Buscar plantilla por número, título o tipo** y elija la plantilla.
3. Confirme el aviso "Se reemplazarán los textos, el tipo y la agenda actual con la plantilla …".
4. Aparece "Plantilla cargada: revise las fechas de la agenda antes de guardar". Ajuste las fechas, elija la **Entidad** y presione **Guardar**.
Qué se copia: título, objetivo, proceso, descripción, comentario, tipo, clasificación, prioridad y toda la agenda con sus productos. Las actividades quedan en PENDIENTE y sin resultado. No se copian la entidad, la fecha ni el estado.
Notas: la plantilla no cambia al usarla. Las plantillas no aparecen en el expediente.
Ver también: Crear un cronograma de trabajo.

## Imprimir un cronograma en hoja A4
Ruta: Menú > VENTAS > CRONOGRAMA > seleccione el cronograma > **Ver**.
1. Presione **Imprimir**. Se abre en otra pestaña el cronograma en formato A4 con los datos de la empresa, la ficha (código, título, entidad, tipo, estado) y la agenda con sus productos y el estado de cada actividad.
2. Imprímalo o guárdelo como PDF desde el navegador.
Notas: el botón aparece solo en un cronograma ya guardado. El diseño de la hoja se puede personalizar por empresa en SEGURIDAD > CONFIGURACIONES > sección **Plantillas**; si su empresa no tiene uno propio se usa el diseño de demo.
<!-- REVISAR: confirmar en la plantilla A4 de demo los campos exactos que se imprimen -->
Ver también: Editar las plantillas de impresión de la empresa (sección Plantillas).

## Ver el expediente de un cliente, paciente o activo
Ruta: Menú > VENTAS > EXPEDIENTE. También con el botón **Expediente** de la lista de cronogramas o **Ver expediente** dentro de un cronograma guardado.
1. En **Entidad** toque el tipo: **Cliente**, **Empleado**, **Proveedor** o **Activo fijo**.
2. Presione **Buscar** y elija la persona o el activo. Para ver otro presione **Cambiar**.
3. Arriba aparece el resumen: **Cronogramas**, **En progreso**, **Finalizados**, actividades **Entregadas**, **Pendientes** y **Vencidas**, **Última actividad** y **Próxima actividad**.
4. Revise las pestañas **Línea de tiempo**, **Resultado / Diagnóstico** y **Productos suministrados**.
5. Para abrir un cronograma, haga clic en su actividad o en el botón con su número (#CRO…).
6. Presione **Imprimir** para imprimir el expediente desde el navegador.
Otros botones: **Cronogramas** (vuelve a la lista) y **Nuevo** (crea un cronograma).
Notas: las plantillas no aparecen en el expediente.
Ver también: Expediente: pestañas y filtros.

## Expediente: pestañas y filtros
Ruta: Menú > VENTAS > EXPEDIENTE > elija la entidad.
Pestañas:
- **Línea de tiempo**: todas las actividades, de la más reciente a la más antigua, con su cronograma, tipo, objetivo, tareas, resultado, comentario, estado y productos.
- **Resultado / Diagnóstico**: solo las actividades que tienen un resultado o diagnóstico escrito (por ejemplo, las enfermedades diagnosticadas de un paciente o las fallas de un vehículo).
- **Productos suministrados**: cada producto con su **Cantidad total** en el período.
Filtros:
- **Período**: por defecto los últimos 12 meses. Cambie las fechas Desde y Hasta para ver otro rango; aparece "Indique el período completo" o "La fecha inicial no puede ser mayor que la final" si están mal.
- **Tipo** (NUTRICION, MEDICINA…), **Estado** (Todos, PENDIENTE, ENTREGADO, VENCIDO) y **Buscar** (objetivo, resultado o producto).
Si no carga, use el enlace **Reintentar**.
Ver también: Ver el expediente de un cliente, paciente o activo.

## Preguntas frecuentes del cronograma de trabajo y el expediente
- ¿Cómo reutilizo un cronograma? Márquelo como **Es plantilla** y guárdelo; en otro cronograma use **Cargar plantilla**. Vea "Reutilizar un cronograma: guardarlo como plantilla y cargarlo".
- ¿Dónde veo las enfermedades diagnosticadas de un paciente? En VENTAS > EXPEDIENTE, elija al paciente y abra la pestaña **Resultado / Diagnóstico** (puede llamarse **Diagnóstico**). Amplíe el **Período** si son de hace más de 12 meses.
- ¿Por qué una actividad aparece VENCIDO? Porque sigue en PENDIENTE y su fecha y hora ya pasaron. Cámbiela a ENTREGADO o muévala a una fecha futura.
- ¿Por qué no puedo modificar un cronograma? Está FINALIZADO (solo lectura) o su rol no tiene permiso de editar.
- ¿Por qué no puedo eliminar un cronograma? Solo se eliminan los que están en DETENIDO.
- ¿El cronograma descuenta inventario o factura los productos? No. Para entregarlos haga la factura o salida de inventario aparte.
- ¿Cómo programo actividades que se repiten? Use **Duplicar** en la actividad y cambie la fecha.
- ¿Dónde veo cuánto producto se le ha dado a un cliente? En el expediente, pestaña **Productos suministrados**.
- ¿Por qué no veo una plantilla en el expediente? Las plantillas no forman parte del historial.
Ver también: Qué es el cronograma de trabajo y el expediente (plan, expediente clínico, plan de mantenimiento).

## Qué contiene el menú BANCO
Ruta: Menú > BANCO.
- **CUENT. BANK**: cuentas bancarias.
- **CHEQUERA**: chequeras.
- **EMITIR CHEQUE**: emisión de cheques.
- **BANK NC**: notas de crédito de banco.
- **BANK ND**: notas de débito de banco.
Las listas tienen los botones **Vistas**, **Editar**, **Eliminar** y **Nuevo**. Seleccione la fila antes de presionar **Editar** o **Eliminar**; si no lo hace aparece "Seleccionar el Registro...".
Buscar en la lista:
- En CUENT. BANK, **Buscar en la lista…** filtra la lista cargada mientras escribe.
- En las demás opciones escriba en **Buscar por número…** y presione el botón de la lupa o Enter.
Notas: en el teléfono el botón **Guardar** está en la barra inferior y los botones **Buscar** abren la búsqueda en una ventana dentro de la misma pantalla. Lo que ve cada usuario depende de los permisos de su rol.
Ver también: Crear una cuenta bancaria, Crear una chequera, Emitir un cheque, Notas de crédito y débito de banco.

## Crear una cuenta bancaria
Ruta: Menú > BANCO > CUENT. BANK. La lista se llama **LISTA DE BANCOS**.
1. Presione **Nuevo**. Se abre **Formulario de Datos**.
2. En la tarjeta **Información** complete **Nombre**, **Moneda** y **Estado**. En **Administrador** use **Buscar** y **Limpiar**. **Balance** no se escribe a mano.
3. En la tarjeta **Tarjeta y comisiones** complete **Numero de tarjeta asociada**, **Fecha de expiracion**, **Comision POS** y **Comision Ahorro**.
4. En la tarjeta **Referencias** complete **Referencia 1**, **Referencia 2** y **Comentario**.
5. En la tarjeta **Acceso al banco** complete **URL de banco**, **Usuario**, **Contraseña** y **Pin**. **Contraseña** y **Pin** se escriben ocultos.
6. Presione **Guardar** (en el teléfono, en la barra inferior).
Mensajes de validación: "El nombre es requerido", "La moneda es requerida" y "El estado es requerido".
Para modificarla, selecciónela en la lista y presione **Editar**. Arriba tiene **Atras**, **Eliminar** y **Guardar**. **Eliminar** pide confirmar "Desea eliminar este Registro...".
<!-- REVISAR: cómo cambia el Balance; uso de Comision POS y Comision Ahorro; qué campos son obligatorios además de los validados -->
Ver también: Crear una chequera.

## Crear una chequera
Ruta: Menú > BANCO > CHEQUERA. La lista se llama **LISTA DE CHEQUERAS**.
1. Presione **Nuevo**. Se abre **CHEQUERA:#**.
2. En la tarjeta **Información** complete **Nombre**, **Estado** y **Moneda**. En **Banco** y **Empleado** use **Buscar** y **Limpiar**.
3. En la tarjeta **Numeración** complete **Serie**, **Valor Inicial** y **Valor Final**. **Valor Corriente** no se escribe a mano.
4. Presione **Guardar** (en el teléfono, en la barra inferior).
Mensajes de validación:
- "Ingrese el Nombre" / "Ingrese la Serie".
- "El valor Inicial es invalido" / "El valor Final es Invalido".
- "Seleccione el Banco" / "Seleccione el Empleado".
Para modificarla, selecciónela en la lista y presione **Editar**. Arriba tiene **Nuevo**, **Atras**, **Eliminar** y **Guardar**. **Eliminar** pide confirmar "Desea eliminar este Registro...".
<!-- REVISAR: uso de Serie y Valor Corriente; para qué se asigna un Empleado; efecto del Estado -->
Ver también: Emitir un cheque.

## Emitir un cheque
Ruta: Menú > BANCO > EMITIR CHEQUE. La lista se llama **LISTA DE EMISION DE CHEQUE**.
1. Presione **Nuevo**. Se abre **Emision De Cheque:#**.
2. En la tarjeta **Información** indique **Fecha**, **Estado** y **Moneda**.
3. En la tarjeta **Chequera**, en **Chequera** use **Buscar** y **Limpiar**. **Numero de Cheque** no se escribe a mano.
4. En la tarjeta **Pago** complete **Monto** y **Pagar A:**.
5. Opcional: en la tarjeta **Referencias** complete **Referencia 1**, **Referencia 2** y **Referencia 3**.
6. Presione **Guardar** (en el teléfono, en la barra inferior).
Mensajes de validación:
- "Ingrese la Fecha" / "Seleccione la chequera" / "Ingrese el beneficiario".
- "Ingrese el Monto": aparece también si el monto es 0.
- "Se ha alcanzdo el Limite de la Chequera".
Para modificarlo, selecciónelo en la lista y presione **Editar**. Arriba tiene **Nuevo**, **Atras**, **Archivos**, **Imprimir**, **Eliminar** y **Guardar**. **Eliminar** pide confirmar "Desea eliminar este Registro...".
<!-- REVISAR: de dónde sale el Numero de Cheque; efecto de pasar el Estado a APLICADO y efecto en el saldo del banco -->
Ver también: Crear una chequera.

## Notas de crédito y débito de banco
Ruta: Menú > BANCO > BANK NC o BANCO > BANK ND. Las listas se llaman **LISTA DE NOTAS DE CREDITO DE BANCO** y **LISTA DE NOTAS DE DEBITO DE BANCO**.
1. Presione **Nuevo**. Se abre **Nota de Credito:#** o **Nota de Debito:#**.
2. En la tarjeta **Información** indique **Fecha**, **Estado**, **Moneda** y **Monto**. En **Banco** use **Buscar** y **Limpiar**.
3. Opcional: en la tarjeta **Referencias** complete **Referencia 1**, **Referencia 2** y **Referencia 3**.
4. Opcional: en la tarjeta **Comentario** escriba el **Comentario**.
5. Presione **Guardar** (en el teléfono, en la barra inferior).
Mensajes de validación: "Ingrese la Fecha", "El monto no puede ser 0" y "Seleccione el Banco".
Para modificarla, selecciónela en la lista y presione **Editar**. Arriba tiene **Nuevo**, **Atras**, **Archivos**, **Imprimir**, **Eliminar** y **Guardar**. **Eliminar** pide confirmar "Desea eliminar este Registro...".
<!-- REVISAR: signo con que cada nota afecta el saldo del banco, por confirmar con el negocio; efecto de pasar el Estado a APLICADO -->
Ver también: Crear una cuenta bancaria.

## Filtrar un reporte, elegir el total (suma, promedio) del pie, exportar a Excel e imprimir
Aplica a los reportes de Inventario, Ventas, Caja, CxC, Cobranza, CxP, Compras, Contabilidad (auxiliares y catálogo) y configurables. No aplica a tickets de 80 mm o 58 mm, contratos, documentos de crédito ni PDF.
1. Debajo de cada título de columna hay un cuadro **Filtrar**. Escriba en uno o en varios a la vez para ver solo las filas que coinciden.
2. En columnas de texto se buscan coincidencias parciales, sin distinguir mayúsculas. En columnas numéricas puede usar >, <, >=, <= o = (ejemplo: >1000 encuentra un valor que se ve 1,250.00).
3. Al bajar por el reporte, los títulos con sus filtros quedan fijos arriba y el pie de totales queda fijo abajo (en computadora y tablet). En el teléfono la tabla se desplaza dentro de su propio recuadro.
4. En el pie, cada columna numérica tiene un combo para elegir el cálculo: **SUMA**, **PROMEDIO**, **MÍNIMO**, **MÁXIMO**, **CONTEO** o **NINGUNO**. Viene con el cálculo propio del reporte; las columnas sin total inician en **NINGUNO**.
5. Pase el mouse (o toque) sobre la pestaña **EXPORTAR / IMPRIMIR**, abajo a la izquierda, y presione **EXPORTAR A EXCEL** o **IMPRIMIR**. En lugar del combo sale el nombre del cálculo con su valor.
Notas:
- Los cálculos usan solo las filas visibles: si filtra, el pie se recalcula con lo filtrado. Con un filtro activo el pie cambia de color y la primera celda muestra **REGISTROS**: X de Y.
- La impresión muestra lo filtrado y el cálculo elegido.
Ver también: Formato de los reportes (mayúsculas, decimales, firma y columnas de costo); Cambios en los reportes de caja (Arqueo de caja, Reporte de caja, Asistencia); Cambios en los reportes de CxC, cobranza, CxP y compras; Reportes de inventario.

## Formato de los reportes (mayúsculas, decimales, firma y columnas de costo)
Ruta: Menú > REPORTES de INVENTARIO, VENTAS, CAJA, CXC, COBRANZA, CXP y COMPRAS. No aplica a los tickets de 80 mm o 58 mm, contratos ni documentos de crédito.
- Los títulos van siempre en MAYÚSCULAS, también en el Excel.
- Los números se muestran con 2 decimales y coma como separador de miles (ejemplo: 1,250.50).
- Al final de cada reporte hay una firma con la fecha y hora y un código de verificación.
- Algunas columnas de apoyo no se exportan ni se imprimen. Por ejemplo, en Lista de inmueble solo se exportan las columnas principales, y en la lista de productos de farmacia los costos y precios no se imprimen.
- Si su usuario no tiene permiso de ver costos (no es administrador y su rol tiene la restricción "NO ES PERMITIDO MOSTRAR COSTOS"), las columnas de costo y sus totales no aparecen en el reporte. Antes podían salir en 0 o mostrar el total en el pie.
- Los reportes que se generan en PDF (como el resumen de caja en rollo o la asistencia en PDF) y los que llegan por correo no tienen filtros ni la pestaña **EXPORTAR / IMPRIMIR**, pero sí tienen este formato; los que llegan por correo también traen la firma.
- Si no hay datos, el reporte muestra "No hay datos a mostrar con los filtros indicados." en lugar de un 0.
- En los reportes que piden **Fecha inicial** y **Fecha final**, las dos vienen con la fecha de hoy; cámbielas si necesita otro rango.
- Al imprimir no salen la fila de filtros ni la pestaña; la hoja por defecto es A4 horizontal.
Ver también: Filtrar un reporte, elegir el total (suma, promedio) del pie, exportar a Excel e imprimir; Cambios en los reportes de CxC, cobranza, CxP y compras; Imprimir los reportes contables en hoja A4.

## Cambios en los reportes de inventario (Lista de item, Conteo, Vencimiento, Item por bodega, Kardex)
Ruta: Menú > INVENTARIO > REPORTES.
- Lista de item, Lista de item con existencia y Lista de item sin existencia: nueva columna **VALOR TOTAL** (precio x cantidad) con suma en el pie; la columna **PRECIO** inicia en PROMEDIO; la columna **FISICO** va vacía para anotar el conteo a mano.
- Lista de item sin existencia: se corrigió el título (antes decía "con existencia").
- Conteo de inventario y el formato de conteo de la lista de item: ahora es una sola tabla con la columna **FISICO** (antes eran dos mitades o tres filas por producto).
- Lista de vencimiento: la fecha de vencimiento y los días van en columnas separadas, **VENCE** y **DÍAS**.
- Item por bodega: una columna por bodega con su suma en el pie; los títulos ya no se repiten cada 30 filas.
- Lista de compras: el total del costo suma todas las monedas. Para ver el total de una sola moneda, filtre la columna **MONEDA**.
- Lista de inmueble: el Excel es de una sola hoja (antes separaba Todos, Activos y Desactivos). Para separarlos, filtre la columna **DISPONIBLE**.
- Rotación de inventario: **ROTACION** y **ROTACION EN DIAS** con 2 decimales y su unidad.
- Master Kardex: una fila por producto con la cantidad y el costo inicial, de entrada, de salida y final.
- Flujo de mercancía (nuevo): mismo formato y columnas que el Master Kardex, pero las entradas y salidas cuentan solo las transacciones que marque en las listas **Transacciones de entrada** y **Transacciones de salida** (selección múltiple con Ctrl). Una lista sin marcar incluye todas las de ese tipo. La cantidad y el costo inicial son los reales del inventario antes de la fecha inicial y los finales son los reales a la fecha final, sin importar las transacciones marcadas. Por eso el final puede no ser igual a inicial + entradas - salidas cuando se filtran transacciones o cuando una compra cambia el costo promedio.
Ver también: Filtrar un reporte, elegir el total (suma, promedio) del pie, exportar a Excel e imprimir; Reportes de inventario.

## Cambios en los reportes de caja (Arqueo de caja, Reporte de caja, Asistencia)
Ruta: Menú > CAJA > REPORTES.
- Arqueo de caja (título **ARQUEO CAJA**): cada sección (**FACTURAS**, **ABONOS**, **INGRESO CAJA**, **EGRESO CAJA** y **GASTOS**) es una tabla con sus propios filtros. El monto va en dos columnas, moneda local y moneda extranjera, con el total de cada moneda en el pie.
- Arqueo de caja: nueva tabla **RESUMEN** con la cantidad y los totales de cada sección, separando contado y crédito.
- Arqueo de caja: los datos del cliente se repiten en cada fila para que pueda filtrar por cliente. La columna **Comentario** no se imprime ni se exporta. Una sección vacía muestra "SIN REGISTROS".
- Reporte de caja (título **MOVIMIENTOS DE CAJA**: abonos, ventas de contado y crédito, ingresos, salidas y formas de pago): ahora termina con la firma, y cada tabla se filtra y totaliza por separado.
- Asistencia (título **RESUMEN DE ASISTENCIA**): tabla estándar con Número, Nombre y Solvencia. En PDF sale en hoja normal. Ahora muestra solo las asistencias del rango de fechas, del usuario filtrado y de su compañía.
Ver también: Filtrar un reporte, elegir el total (suma, promedio) del pie, exportar a Excel e imprimir; Formato de los reportes (mayúsculas, decimales, firma y columnas de costo); Cerrar caja (cierre / arqueo); Cambios en los reportes de CxC, cobranza, CxP y compras; Imprimir el resumen de caja en ticket de 80 mm (detalle de cada transacción).

## Imprimir el resumen de caja en ticket de 80 mm (detalle de cada transacción)
Ruta: Menú > CAJA > REPORTES. <!-- REVISAR: nombre exacto de la opción en el menú de la BD; la pantalla de filtros se titula "Lista de abonos" -->
1. Indique **Fecha inicial**, **Fecha final**, **Hora inicial**, **Hora final** y **Usuario** (o **TODOS**).
2. Presione **Ver reporte**. Se genera un PDF titulado **RESUMEN DE CAJA** para papel de 80 mm.
3. Desde 2026-12-17, antes de los totales, el resumen imprime el detalle de cada transacción, separado por moneda (Córdobas con barra azul, Dólares con barra verde) y por sección: **ABONOS**, **VENTAS CONTADO**, **CREDITO PRIMA**, **INGRESO DE CAJA** y **SALIDA DE CAJA**.
4. Cada transacción ocupa tres líneas:
   - Línea 1: número de transacción, fecha y hora.
   - Línea 2: cliente, concepto o tipo, subtipo y nota. Los datos vacíos o repetidos no se imprimen.
   - Línea 3: **Monto:** con el símbolo de la moneda, a la izquierda.
5. Al final de cada sección sale **Cant:** (cantidad de transacciones) y, debajo, **Total:** con el subtotal. Use estos subtotales para cuadrar contra los totales del resumen, que siguen igual que antes.
Notas:
- Las secciones sin movimientos no se imprimen.
- En las compañías lotificadoras (desde 2026-12-22), la sección de abonos se titula ABONOS POR FORMA DE PAGO y agrupa las transacciones bajo un subtítulo por cada forma de pago (por ejemplo EFECTIVO, TRANSFERENCIA) con su subtotal. La forma de pago es la que se escribe en el campo Modo de pago del abono; si está vacío, sale en SIN FORMA DE PAGO. En el Reporte de caja (MOVIMIENTOS DE CAJA), la columna Categoria de los abonos se llama Forma de pago.
- Antes el resumen solo mostraba los totales por categoría.
- Según el tipo de su empresa, el resumen puede tener un formato propio sin este detalle.
- Diferencia con el Reporte de caja (**MOVIMIENTOS DE CAJA**): ese muestra todas las columnas en formato ancho; el resumen es la versión compacta para ticket.
Ver también: Cambios en los reportes de caja (Arqueo de caja, Reporte de caja, Asistencia); Cerrar caja (cierre / arqueo).

## Cambios en los reportes de CxC, cobranza, CxP y compras
Ruta: Menú > CXC > REPORTES, COBRANZA > REPORTES, CXP > REPORTES y COMPRAS > REPORTES.
- Gestor de cobro (CxC): ya no hay subtotal por cliente. Filtre la columna **NO** (cliente) para ver su total en el pie.
- Lista de clientes (CxC): los totales de balance y capital por moneda (C$ y $) aparecen debajo del título. El pie suma todas las monedas: para una sola, filtre **MONEDA**.
- Consulta SIN RIESGO (CxC): cada sección (Direcciones, Teléfonos, créditos vigentes, créditos cancelados y consultas) es una tabla, con una fila por crédito.
- Consulta de pagos por factura (la página que se comparte con el cliente): usa el formato de los reportes, con los datos del cliente arriba y la tabla de pagos. Los pagos sin usuario muestran la fecha en rojo.
- Comisión de proveedor (Cobranza): las columnas A) a N) llevan su nombre completo y el total sale en el pie (ya no hay filas de fórmula). La tabla de ayuda de fórmulas va aparte.
- Cartera de documentos (Cobranza): vuelve a mostrar la columna **Saldo**.
- Reporte de taller (Compras): en el formato **Default**, Problema, Nota, Solución, Estado, Modelo, Artículo, Otra descripción y Referencias van juntos en la columna **DETALLE**.
- Comparativo mensual de gasto (CxP): el gráfico de pastel no se exporta ni se imprime; sus montos conservan los decimales.
Ver también: Formato de los reportes (mayúsculas, decimales, firma y columnas de costo); Reportes de cuentas por cobrar y cobranza; Ver el reporte de taller (órdenes de taller por colaborador y estado).

## Cambios en los reportes de contabilidad (Auxiliar de cuenta, Auxiliar por tipo de comprobante, Catálogo de cuentas)
Ruta: Menú > CONTABILIDAD > REPORTES.
<!-- REVISAR: confirmar en el menú de la BD el nombre exacto de la opción de reportes de CONTABILIDAD. -->
- **AUXILIAR DE CUENTA**, **AUXILIAR DE MOVIMIENTOS POR TIPO DE COMPROBANTES** y **CATALOGO DE CUENTA** ahora son tablas estándar: cada columna tiene su cuadro **Filtrar**, el pie tiene el combo **SUMA**, **PROMEDIO**, **MÍNIMO** o **MÁXIMO** en **Debito** y **Credito**, la pestaña **EXPORTAR / IMPRIMIR** está abajo a la izquierda y al final va la firma.
- Auxiliares: **Fecha** es la primera columna y hay una nueva columna visible **Referencia**. Ya no se agrupan las filas por comprobante al dar clic: la **Nota** es una columna más. Para ver un solo comprobante, filtre la columna **Comprobante**.
- Catálogo de cuentas: el nombre de la cuenta lleva sangría según su nivel y las cuentas de agrupación salen en negrita. La columna **Operativa** muestra SI o NO.
Ver también: Filtrar un reporte, elegir el total (suma, promedio) del pie, exportar a Excel e imprimir; Cambios en los estados financieros (Balance general, Estado de resultado, Balanza de comprobación); Imprimir los reportes contables en hoja A4.

## Cambios en los estados financieros (Balance general, Estado de resultado, Balanza de comprobación)
Ruta: Menú > CONTABILIDAD > REPORTES.
Los estados financieros (Balance general, Estado de resultado, Balanza de comprobación, Flujo de caja, Presupuesto mensual y Razones financieras) tienen formato profesional: cada sección con su barra de título, montos con 2 decimales y separador de miles, total de sección con doble línea, sangría por nivel de cuenta y cuentas de agrupación en negrita. No tienen filtros por columna, para no alterar los totales ni el cuadre. Al final llevan las firmas **ELABORADO POR**, **REVISADO POR** y **AUTORIZADO POR** y la firma del sistema.
- Balance general: ahora va en una sola columna con las secciones **ACTIVO**, **PASIVO** y **CAPITAL**, cada una con su total, más **TOTAL ACTIVO** y **TOTAL PASIVO + CAPITAL**. Abajo sale una franja verde **CUADRADO** o roja **NO CUADRA** con la diferencia.
- Estado de resultado: secciones **INGRESOS**, **COSTOS** y **GASTOS** con las columnas **Mensual** y **Acumulado**, el total de cada sección y **UTILIDAD (PERDIDA) DEL PERIODO**. El centro de costo aparece como subtítulo.
- Balanza de comprobación: totales **DEBITOS** y **CREDITOS** con la franja de cuadre. Las cuentas de agrupación salen en negrita (antes en rosado).
Ver también: Cambios en el Flujo de caja, Presupuesto mensual y Razones financieras; Imprimir los reportes contables en hoja A4.

## Cambios en el Flujo de caja, Presupuesto mensual y Razones financieras
Ruta: Menú > CONTABILIDAD > REPORTES.
Tienen el mismo formato de los estados financieros: secciones con barra de título, totales con doble línea, sin filtros por columna y con las firmas **ELABORADO POR**, **REVISADO POR** y **AUTORIZADO POR** al final.
- Flujo de caja: una sección por tipo (**ENTRADA** y **SALIDA**) con **Saldo inicial**, **Saldo final** y **Flujo**. Al final salen **SALDO FINAL CALCULADO**, **SALDO FINAL DE CAJA** y **DIFERENCIA**, con la nota: si la diferencia es negativa debe ser igual a la cuenta de provisiones.
- Presupuesto mensual: nuevas columnas **Diferencia (presupuesto - realizado)** y **% Ejecutado**, con sus totales.
- Razones financieras: secciones **RAZONES** e **INDICADORES**; los grupos aparecen como subtítulos.
Ver también: Cambios en los estados financieros (Balance general, Estado de resultado, Balanza de comprobación); Imprimir los reportes contables en hoja A4.

## Imprimir los reportes contables en hoja A4
Ruta: Menú > CONTABILIDAD > REPORTES.
1. Abra el reporte y pase el mouse (o toque) sobre la pestaña **EXPORTAR / IMPRIMIR**, abajo a la izquierda.
2. Presione **IMPRIMIR**.
3. En el diálogo de impresión del navegador elija papel **A4**, márgenes **Predeterminados** y active **Gráficos de fondo** para conservar los colores (barras de título y franja de cuadre).
Notas:
- La hoja sale vertical en Balance general, Estado de resultado, Flujo de caja, Presupuesto mensual, Razones financieras y Catálogo de cuentas; horizontal en la Balanza de comprobación y los auxiliares.
- No se imprimen la pestaña ni los filtros. El encabezado de la tabla se repite en cada página y el bloque de firmas no se parte entre dos hojas.
Ver también: Formato de los reportes (mayúsculas, decimales, firma y columnas de costo).

## Reportes de ventas
Ruta: Menú > VENTAS > REPORTES (también FACTURACION > REPORTES).
1. Elija el reporte: detalle de ventas, resumen de ventas, ventas por cliente, utilidad, etc.
2. Indique el rango de fechas y los filtros.
3. Vea, imprima o exporte el reporte.
También puede preguntarle a Jordania: "¿Cuánto vendí ayer?" o "¿Cuáles son los productos más vendidos este mes?".
Ver también: Crear un reporte con el Constructor de Reportes (Builder Report).

## Reportes de inventario
Ruta: Menú > INVENTARIO > REPORTES.
Movimientos por bodega, Movimientos, Master Kardex, Flujo de mercancía, Lista de item, Lista de vencimiento, Item por bodega, Lista de item con existencia, Lista de item sin existencia, Lista de inmueble, Lista de compras, Conteo de inventario, Reporte de info productos, Rotación de inventario y Costo de venta. También los reportes configurables Productos por transacción, Detalle de movimiento de un producto, Solicitudes de compra y Pedidos Ya.
Todos se filtran, totalizan, exportan a Excel e imprimen de la misma forma.
En **Movimientos** y **Movimientos por bodega** el producto se elige con el botón **Buscar**: se abre la ventana de búsqueda de productos, seleccione uno y su código y nombre quedan en el campo **Producto**. **Limpiar** quita el producto elegido. El producto es obligatorio para ver el reporte.
Ver también: Filtrar un reporte, elegir el total (suma, promedio) del pie, exportar a Excel e imprimir; Cambios en los reportes de inventario (Lista de item, Conteo, Vencimiento, Item por bodega, Kardex); Ver el reporte de costo de venta (costo de lo vendido por producto); Crear un reporte con el Constructor de Reportes (Builder Report).

## Ver el reporte de costo de venta (costo de lo vendido por producto)
Ruta: Menú > INVENTARIO > REPORTES > COSTO DE VENTA.
Muestra cada línea facturada en el rango (los mismos datos del reporte Detalle de Venta) con su costo unitario y su costo de venta. La utilidad (ganancia) se consulta en el reporte Detalle de Venta.
1. Indique la **Fecha inicial** y la **Fecha final**.
2. En **Categorías** elija **TODOS** o una categoría.
3. En **Bodegas** elija **TODAS** o una bodega.
4. En **Usuarios** elija el vendedor. La opción **TODOS** solo aparece si su rol lo permite; si no, solo verá sus propias ventas.
5. En **Causa** elija **TODAS**, **Credito** o **Contado**.
6. Presione **Ver reporte**.
Notas: si el resultado supera 1500 líneas, en lugar de mostrarse en pantalla se descarga un archivo CSV llamado costo_de_venta_AAAAMMDD.csv, que puede abrir en Excel.
Restricciones: para ver la opción, el rol debe tener permiso sobre el menú COSTO DE VENTA (lo asigna el administrador). Después de asignarlo, los usuarios deben cerrar sesión y volver a entrar.
Ver también: Columnas y totales del reporte de costo de venta; Reportes de ventas.

## Columnas y totales del reporte de costo de venta
Ruta: Menú > INVENTARIO > REPORTES > COSTO DE VENTA.
Columnas del reporte, en este orden:
- **Factura**, **Tipo** y **Fecha** de la venta.
- **Código producto**: el nombre de esta columna puede cambiar según el tipo de empresa, igual que en el reporte Detalle de Venta.
- **Nombre** del producto y **Categoría**.
- **Cantidad** vendida.
- **Costo unitario** del producto.
- **Costo de venta** = Cantidad x Costo unitario.
Totales: al final se suman Cantidad y Costo de venta.
Los montos se muestran con el símbolo de la moneda de reporte de su empresa. Si el resultado se descarga en CSV, el archivo trae las mismas columnas.
Notas: este reporte solo muestra costos; no incluye Utilidad ni Utilidad %. Para ver la utilidad use el reporte Detalle de Venta.
Ver también: Ver el reporte de costo de venta (costo de lo vendido por producto).

## Reportes de cuentas por cobrar y cobranza
Ruta: Menú > CXC > REPORTES y COBRANZA > REPORTES.
Cartera de clientes, documentos de crédito, pagos, estado de cuenta, clientes con mora.
Ver también: Asignar clientes a un gestor de cobranza; Cambios en los reportes de CxC, cobranza, CxP y compras; Crear un reporte con el Constructor de Reportes (Builder Report).

## Ver el reporte de taller (órdenes de taller por colaborador y estado)
Ruta: Menú > COMPRAS > REPORTES > Reporte de taller.
<!-- REVISAR: nombre exacto del menú y de la opción del reporte de taller en el menú de reportes de Compras -->
1. En **Filtros** elija los **Colaboradores** (puede elegir varios, o **TODOS**).
2. Indique la **Fecha inicial** y la **Fecha final** (vienen con la fecha de hoy).
3. Si desea ver solo un cliente, escriba su **Código de cliente**.
4. En **Formato de visualización** elija cómo ver el detalle de documentos:
  - **Default** (viene seleccionado): una fila por documento con Documento, Fecha, Cod Cliente, Cliente, Colaborador, Factura y la columna **Detalle**, que reúne Problema, Nota, Solución, Estado, Modelo, Artículo, Otra Desc y Referencias.
  - **Tabla**: una fila por documento con todos los datos en columnas: Documento, Fecha, Cod Cliente, Cliente, Colaborador, Factura, Problema, Nota, Solución, Estado, Modelo, Artículo, Otra Desc y Referencias. Útil para revisar o exportar muchos documentos.
5. Presione **Ver reporte**.
Notas:
- La tabla resumen de arriba (cantidades por Estado y colaborador) se muestra igual en los dos formatos.
- En pantallas angostas la tabla se desplaza hacia los lados (scroll horizontal).
- Si falta una fecha o no elige colaboradores aparece "Completar los Parametros".
Ver también: Registrar una orden de taller; Cambios en los reportes de CxC, cobranza, CxP y compras.

## Ver estadísticas de inmuebles
Ruta: Menú > ESTADISTICA > INMUEBLE.
1. Entre a ESTADISTICA > INMUEBLE. Se abre **Estadísticas de inmuebles**, un tablero de Google Data Studio con el comportamiento de las propiedades.
2. Revise la información directamente en el tablero.
3. Para verlo en pantalla completa presione **Abrir en pestaña nueva**.
Notas: el tablero se carga desde internet; si no se muestra, revise su conexión o use **Abrir en pestaña nueva**. <!-- REVISAR: el enlace del tablero de Data Studio es fijo en la vista; confirmar si es el mismo para todas las empresas y si muestra solo los datos de la empresa -->
Ver también: Ver estadísticas de clientes.

## Ver estadísticas de clientes
Ruta: Menú > ESTADISTICA > CLIENTES.
La pantalla **Estadísticas de clientes** muestra fuentes de contacto, intereses, agentes y cierres de clientes en un rango de fechas.
1. En la tarjeta **Rango de fechas** indique **Inicio** y **Fin** (formato AAAA-MM-DD). Al entrar se muestra el mes actual.
2. Presione **Filtrar**. El rango consultado aparece junto al título.
3. Revise los indicadores: **Total de contactos**, **Clientes cerrados**, **Agentes activos** e **Interés principal**.
4. Revise los gráficos: **Fuente de contacto**, **Interés del cliente**, **Tipo de propiedad**, **Clientes asignados**, **Clasificación por agente** y **Cierre de clientes**.
Si un gráfico no tiene información muestra "Sin datos en el rango seleccionado".
Mensajes al filtrar:
* "La fecha de inicio debe tener el formato AAAA-MM-DD" / "La fecha de fin debe tener el formato AAAA-MM-DD".
* "La fecha de inicio no puede ser mayor que la fecha de fin".
Notas: para entrar a esta pantalla su rol necesita acceso a ESTADISTICA > INMUEBLE. <!-- REVISAR: customer_realstate valida el permiso de real_state (INMUEBLE); confirmar si es intencional -->
Ver también: Ver estadísticas de inmuebles.

## Ver el calendario de programación
Ruta: Menú > CALENDARIO > PROGRAMACION.
La pantalla **Programación** muestra en un calendario las tareas, visitas y citas programadas, y además eventos automáticos de documentos: facturas, órdenes de taller (fecha de siguiente visita) y abonos.
1. Use las flechas para ir al periodo anterior o siguiente (en PC también al año anterior o siguiente) y **Hoy** para volver a la fecha actual.
2. En PC cambie la vista con **Mes**, **Semana**, **Día** o **Año**. En el teléfono se muestra la vista de lista de la semana.
3. En PC pase el mouse sobre un evento para ver su descripción.
4. Haga clic en un evento para abrirlo.
Eventos automáticos: al hacer clic en una factura, orden de taller o abono se abre una ventana con la información del documento (Código, Cliente, Teléfono, Activo fijo o Descripción) y los botones **Imprimir**, **Abrir documento** (lo abre en una pestaña nueva) y **Cerrar**. Estos eventos no se modifican desde el calendario.
Notas: qué facturas aparecen (registradas o aplicadas, con o sin hora) depende de la configuración de su empresa.
Ver también: Programar una tarea o visita en el calendario; Modificar, eliminar o imprimir un evento del calendario.

## Programar una tarea o visita en el calendario
Ruta: Menú > CALENDARIO > PROGRAMACION.
Sirve para agendar una tarea, visita, cita o recordatorio.
1. Presione **Agregar** o, en PC, haga clic sobre un día del calendario. En el teléfono use siempre el botón **Agregar** (arriba a la derecha). Se abre **Nueva programación**.
2. En el bloque **Detalle** escriba el **Título del evento** y la **Descripción del evento**, y en **Etiqueta** elija el tipo (tag) de la programación; no deje "Seleccione…".
3. En el bloque **Cuándo** indique la **Fecha** y, si desea, la **Hora (opcional)**. Con **Agregar** la fecha propuesta es hoy; al hacer clic en un día, la de ese día.
4. Presione **Guardar**.
La ventana se cierra solo si la programación se guardó. Si ocurre un error se muestra el mensaje y la ventana queda abierta con sus datos para corregir o volver a guardar. **Cerrar** o la X salen sin guardar.
Mensajes de validación (debajo de cada campo):
* "El título del evento es obligatorio."
* "La descripción del evento es obligatoria."
* "La fecha del evento es obligatoria."
* "Debe seleccionar una etiqueta."
Ver también: Modificar, eliminar o imprimir un evento del calendario, Crear una tarea para un colaborador.

## Modificar, eliminar o imprimir un evento del calendario
Ruta: Menú > CALENDARIO > PROGRAMACION.
Modificar una programación:
1. Haga clic sobre la programación en el calendario. Se abre **Editar programación** con su código.
2. Cambie los datos de **Detalle** y **Cuándo** y presione **Guardar**.
Eliminar una programación:
1. Ábrala y presione **Eliminar**.
2. Confirme el mensaje "¿Desea eliminar la programación seleccionada? Esta acción no se puede deshacer.".
Imprimir:
* Una programación: ábrala y presione **Imprimir**; se abre en una pestaña nueva.
* Todos los eventos de un día (en PC): cambie a la vista **Día**, vaya a la fecha y presione **Imprimir** en la barra del calendario. En otra vista aparece "Cambie a la vista Día para imprimir".
* Una factura, orden de taller o abono: haga clic en el evento y use **Imprimir** o **Abrir documento**.
Notas: **Eliminar** e **Imprimir** solo aparecen al editar una programación existente. Si la programación ya no existe aparece "No se encontró la programación seleccionada".
Ver también: Ver el calendario de programación.

## Qué contiene el menú CONTABILIDAD
Ruta: Menú > CONTABILIDAD.
El menú CONTABILIDAD agrupa las opciones para llevar la contabilidad de la empresa:
- **CUENTAS**: catálogo de cuentas contables.
- **NIVEL DE CUENTA**: formato y longitud de los códigos de cuenta.
- **NATURALEZA**: naturaleza deudora (D) o acreedora (C) de las cuentas.
- **PERIODOS**: periodos contables y sus ciclos.
- **CENTRO DE COSTO**: centros de costo.
- **MONEDAS**: monedas de la empresa y la **Herramienta** de tipo de cambio.
- **COMPROBANTES**: asientos contables (débitos y créditos).
- **PROCESOS**: cerrar ciclo, mayorizar, contabilizar documentos, tipo de cambio y notificaciones.
- **PARAMETROS**: cuentas principales, monedas y razones financieras.
- **INDICADORES**: indicadores financieros.
Orden recomendado al empezar: niveles, naturaleza, centros de costo, monedas, cuentas, periodos y ciclos; después comprobantes y procesos.
Notas: en el teléfono el botón **Guardar** está en la barra inferior de la pantalla. Lo que ve cada usuario depende de los permisos de su rol.

## Configurar los niveles de cuenta
Ruta: Menú > CONTABILIDAD > NIVEL DE CUENTA.
El nivel define cómo se escriben los códigos de las cuentas (por ejemplo 1, 1-01, 1-01-001).
1. En **NIVELES DE CUENTAS** presione **Nuevo**. Se abre **Nuevo nivel de cuenta**.
2. En **Datos del nivel** complete:
   - **Nombre** y **Descripción**.
   - **Separador**: carácter que separa los grupos del código (por ejemplo -).
   - **Longitud total**: cantidad total de caracteres del código, incluidos los separadores.
   - **Longitud del grupo**: cantidad de caracteres del último grupo del código.
   - **Es operativa**: márquelo si las cuentas de este nivel reciben movimientos en los comprobantes (cuentas de detalle).
3. Presione **Guardar**.
Para modificarlo ábralo en la lista (**Nivel de cuenta**); para darlo de baja presione **Eliminar**.
Ver también: Crear una cuenta contable.

## Configurar la naturaleza de las cuentas
Ruta: Menú > CONTABILIDAD > NATURALEZA.
La naturaleza indica si la cuenta aumenta con el débito (deudora, D: activos, costos, gastos) o con el crédito (acreedora, C: pasivos, capital, ingresos).
1. En **NATURALEZA DE CUENTAS** presione **Nuevo**. Se abre **Nueva naturaleza de cuenta**.
2. En **Datos de la naturaleza** escriba el **Nombre** (por ejemplo ACTIVO), la **Naturaleza (C|D)** y la **Descripción**.
3. Presione **Guardar**.
Para modificarla ábrala en la lista (**Naturaleza de cuenta**); para darla de baja presione **Eliminar**.

## Centros de costo
Ruta: Menú > CONTABILIDAD > CENTRO DE COSTO.
Los centros de costo permiten separar los movimientos por área, sucursal o proyecto.
1. En **LISTA DE CENTRO DE COSTOS** presione **Nuevo**. Se abre **Nuevo centro de costo**.
2. En **Datos del centro de costo** complete el **Código**, el **Código padre (centro de costo superior)** si depende de otro, el **Nivel** y la **Descripción**.
3. Presione **Guardar**.
Para modificarlo ábralo en la lista (**Centro de costo**); para darlo de baja presione **Eliminar**.
El centro de costo se asigna a la cuenta (campo **Centro de costo**) y a cada línea del comprobante (columna **CC**).

## Crear una cuenta contable
Ruta: Menú > CONTABILIDAD > CUENTAS.
1. En **CATALOGO DE CUENTAS** presione **Nuevo**. Se abre **Nueva cuenta contable**.
2. En **Datos de la cuenta** escriba el **Código**, el **Código padre** (cuenta superior; vacío si es una cuenta principal), el **Nombre** y la **Descripción**.
3. En **Clasificación** elija el **Nivel**, la **Naturaleza / Tipo**, el **Centro de costo** y la **Moneda**.
4. Marque **Es operativa** si la cuenta recibirá movimientos en los comprobantes.
5. Presione **Guardar**.
Restricciones:
- El código no puede repetirse: "EL CODIGO DE LA CUENTA YA ESTA RESERVADO...".
- El código debe tener la longitud total y la longitud del último grupo definidas en el nivel elegido; si no, "EL CODIGO DE LA CUENTA TIENE UN FORMATO INCORRECTO".
- **Es operativa** debe coincidir con lo definido en el nivel; si no, "OPERATIVIDAD DE LA CUENTA NO ES VALIDA".
Ver también: Configurar los niveles de cuenta.

## Modificar o eliminar una cuenta contable
Ruta: Menú > CONTABILIDAD > CUENTAS.
1. Busque la cuenta con **Buscar cuenta…** y ábrala. Se abre **Cuenta contable**.
2. Cambie los datos y presione **Guardar**. Se aplican las mismas validaciones que al crearla (código único, formato del nivel y **Es operativa**).
3. En **Histórico de balances** vea en un gráfico los últimos 12 saldos de la cuenta (o **Sin balances** si aún no tiene).
4. Para darla de baja presione **Eliminar** y confirme.
Restricciones: no se puede eliminar una cuenta que tiene subcuentas ("ELIMINAR PRIMERAMENTE LAS CUENTAS DE MAS BAJO NIVEL") ni una cuenta con saldo o movimientos. Si su permiso es **Propios**, solo puede eliminar las cuentas que usted creó.

## Configurar monedas
Ruta: Menú > CONTABILIDAD > MONEDAS.
1. En **MONEDAS** presione **Nuevo**. Se abre **Nueva moneda**.
2. En **Moneda** elija la **Moneda** que usará la empresa y escriba su **Símbolo** (por ejemplo C$ o $).
3. Presione **Guardar**.
Para cambiar el símbolo abra la moneda en la lista y presione **Guardar**; para quitarla presione **Eliminar**.
Botones de la lista: **Herramienta** (abre la herramienta de tipo de cambio) y **Archivos** (subir el archivo de tasas de cambio en la ventana **Documentos**).
Ver también: Actualizar el tipo de cambio (herramienta de monedas); Adjuntar, subir o ver archivos de un documento (botón Archivos).

## Actualizar el tipo de cambio (herramienta de monedas)
Ruta: Menú > CONTABILIDAD > MONEDAS > **Herramienta**.
Se abre **Herramientas de monedas** con tres tarjetas:
- **Actualizar tipo de cambio**: escriba el **Valor**, la **Fecha inicial** y la **Fecha final**, y presione **Actualizar tipo de cambio**. posMe guarda la tasa en todos los días del rango. El **Valor** puede escribirse de cualquiera de las dos formas: córdobas por dólar (por ejemplo 36.6243) o dólares por córdoba (por ejemplo 0.0273); el resultado es el mismo.
- **Reporte de tipo de cambio**: indique **Fecha inicial** y **Fecha final** y presione **Ver reporte**; se abre en una pestaña nueva.
- **Procesar archivo**: suba antes el archivo con el botón **Archivos** de la lista de MONEDAS, escriba su nombre en **Archivo** y presione **Procesar archivo**. El archivo (CSV) lleva las columnas FECHA (AAAA-MM-DD), MONEDA_LOCAL, TASA_DE_CAMBIO, MONEDA_EXTRANJERA y TIPO. La tasa también se acepta de las dos formas. Cada línea debe usar la moneda por defecto y la moneda externa de la empresa; si no, aparece "LAS MONEDAS DEBEN SER LA MONEDA POR DEFECTO Y LA EXTERNA REVISAR LINEA" con el número de línea.
También puede descargar el tipo de cambio del BCN en CONTABILIDAD > PROCESOS, tarjeta **Tipo de cambio**: elija **Periodo** y **Ciclo** y presione **Actualizar tipo de cambio** (requiere internet y que el servicio esté configurado para su empresa).
Notas: por cualquiera de las tres vías posMe guarda las dos direcciones de la tasa (dólar a córdoba y córdoba a dólar) con 8 decimales. Los comprobantes necesitan tipo de cambio en su fecha.
Ver también: Cómo funciona la tasa de cambio (córdobas por dólar).

## Cómo funciona la tasa de cambio (córdobas por dólar)
Ruta: Menú > CONTABILIDAD > MONEDAS > **Herramienta** (para cargarla).
posMe usa una sola tasa por día: cuántos córdobas vale 1 dólar (por ejemplo 36.6243). De ella calcula la inversa (1 córdoba = 0.0273 dólares) y convierte siempre igual en todo el sistema, sin importar cómo se cargó la tasa.
- Facturas, abonos y créditos usan la tasa de la fecha del documento. Si esa fecha no tiene tasa cargada, se usa la tasa de hoy; si tampoco hay tasa de hoy aparece "NO EXISTE LA TASA DE CAMBIO ... PARA LA FECHA". Cargue la tasa y repita la operación.
- Las pantallas de caja, compras, citas, consultas médicas, RRHH y los recibos impresos muestran el tipo de cambio de compra y de venta en córdobas por dólar (alrededor de 36), no 0.03. Según la configuración de su empresa, la compra y la venta pueden ser algo menor y mayor que la tasa del día.
- Los reportes de CxC (estado de cuenta del cliente, documentos de crédito, interés por período, crédito en dólares, crédito de clientes y por usuario, información de proyecto) convierten los montos con la tasa del día en córdobas por dólar y muestran el tipo de cambio de compra y venta alrededor de 36 (antes podían mostrar 0.03).
<!-- REVISAR: nombres exactos en CXC > REPORTES de los reportes de interes por periodo, credito en dolares, credito por usuario e informacion de proyecto -->
- En el dashboard principal, el panel **Tipo de cambio** muestra **Dolar a Cordoba** (por ejemplo 36.62, con 2 decimales) y **Cordoba a Dolar** (por ejemplo 0.0273, con 4 decimales). En el dashboard de tarjetas se ve como **Tipo de cambio (C$ por US$)**.
Ver también: Actualizar el tipo de cambio (herramienta de monedas); Cobrar una factura en córdobas y dólares (cambio o vuelto).

## Crear periodos y ciclos contables
Ruta: Menú > CONTABILIDAD > PERIODOS.
Un periodo es normalmente un año contable y se divide en ciclos (normalmente meses).
1. En **PERIODOS CONTABLES** presione **Nuevo**. Se abre **Periodo contable**.
2. En **Periodo** escriba el **Nombre**, elija el **Estado**, la **Fecha inicial**, la **Fecha final** y la **Descripción**. El **Código de periodo** lo asigna posMe.
3. En **Ciclos del periodo** presione **Agregar ciclo** una vez por cada ciclo. posMe calcula las fechas **Inicio** y **Fin** mes a mes desde la fecha inicial del periodo; puede corregirlas.
4. Elija el **Estado** de cada ciclo.
5. Presione **Guardar**.
Para quitar ciclos márquelos y presione **Quitar marcados**. Para modificar el periodo ábralo en la lista; para darlo de baja presione **Eliminar**.
Restricciones:
- El periodo no puede solaparse con otro periodo contable.
- Cada ciclo debe tener estado, fecha inicial y fecha final, quedar dentro de las fechas del periodo y no solaparse con otro ciclo.
- No se puede quitar un ciclo que tiene comprobantes o que está cerrado, ni eliminar un periodo que tiene comprobantes.
<!-- REVISAR: nombres exactos de los estados de periodo y ciclo (abierto / cerrado) -->

## Abrir y cerrar periodos contables
Ruta: Menú > CONTABILIDAD > PERIODOS y CONTABILIDAD > PROCESOS.
- Abrir un periodo: créelo en PERIODOS con sus ciclos en estado abierto (ver Crear periodos y ciclos contables).
- Cerrar un mes (ciclo): use PROCESOS > **Cerrar ciclo** (ver Mayorizar y cerrar un ciclo contable).
- Cerrar el periodo (año): se cierra solo al cerrar su último ciclo.
- Antes de cerrar el último ciclo del año cree el periodo siguiente, porque el cierre exige que exista el ciclo siguiente.
Notas: con el ciclo cerrado no se pueden registrar ni anular documentos con fechas de ese ciclo.

## Registrar un comprobante contable
Ruta: Menú > CONTABILIDAD > COMPROBANTES.
1. En **LISTA DE COMPROBANTES** presione **Nuevo**. Se abre **Nuevo comprobante**.
2. En **Datos del comprobante** indique **Fecha**, **Estado**, **Tipo**, **Moneda** y **Beneficiario** (obligatorio). El **Tipo de cambio** se muestra solo.
3. Opcional: en **Referencias y plantilla** complete **Referencia 1**, **Referencia 2**, **Referencia 3**, **Comentario** y **Descripción**.
4. En **Movimientos** presione **Agregar cuenta**, elija la cuenta y escriba el **Débito** o el **Crédito**; en **CC** elija el centro de costo si aplica. Para quitar líneas márquelas y presione **Quitar marcadas**.
5. Revise **Estado del comprobante**: debe decir **Cuadrado** (Total débito igual a Total crédito). Si dice **Descuadrado** muestra la diferencia.
6. Presione **Guardar**.
Usar una plantilla: presione **Abrir plantilla** y elija un comprobante modelo; posMe crea el comprobante nuevo a partir de él.
Restricciones: el comprobante debe estar cuadrado; la fecha debe estar dentro de un ciclo contable abierto ("TODO COMPROBANTE DEBE DE PERTENECER A UN CICLO" o "EL CICLO ESTA CERRADO..."); y debe existir tipo de cambio para esa fecha ("NO EXISTE LA TASA DE CAMBIO PARA: ...").
Ver también: Actualizar el tipo de cambio (herramienta de monedas).

## Buscar, modificar, imprimir o eliminar un comprobante
Ruta: Menú > CONTABILIDAD > COMPROBANTES.
1. Escriba el número en **Buscar por número de comprobante…** y presione Enter o la lupa; también puede abrirlo desde la lista.
2. Se abre **Comprobante #**. Use **Anterior** y **Siguiente** para pasar al comprobante anterior o siguiente.
3. Modifique los datos o los **Movimientos** y presione **Guardar** (debe seguir **Cuadrado**).
4. **Imprimir** muestra el comprobante para imprimir; **Auditoría** muestra su historial; **Archivos** adjunta documentos de soporte. En el teléfono **Nuevo**, **Auditoría** e **Imprimir** están en **Más**.
5. Marque **Es plantilla** y escriba el **Título de la plantilla** para reutilizarlo con **Abrir plantilla**.
6. Para eliminarlo presione **Eliminar** y confirme.
Restricciones: no se puede modificar ni eliminar un comprobante de un ciclo cerrado ("EL CICLO ESTA CERRADO, EL COMPROBANTE NO PUEDE SER EDITADO") ni pasarlo a un ciclo cerrado; el estado del comprobante debe permitir eliminarlo. Si el comprobante venía de un documento (factura, abono...), al eliminarlo el documento queda pendiente de contabilizar.
<!-- REVISAR: contenido exacto de la pantalla Auditoría -->

## Contabilizar documentos
Ruta: Menú > CONTABILIDAD > PROCESOS, tarjeta **Contabilizar documentos**.
Genera los comprobantes contables de los documentos (facturas, abonos, compras, etc.) que aún no tienen comprobante.
1. En **Transacción** elija el tipo de documento o **TODAS**.
2. Presione **Contabilizar** y confirme.
3. Revise los comprobantes generados en CONTABILIDAD > COMPROBANTES.
Notas: las cuentas que usa cada documento dependen de la configuración de su empresa.
Otra tarjeta de PROCESOS, **Notificaciones**: elija la **Notificación** y presione **Ejecutar** para correr ese proceso de notificación, o **Limpiar** para borrar las notificaciones de esa etiqueta.
<!-- REVISAR: qué tipos de documento se contabilizan y si exigen ciclo abierto -->

## Mayorizar y cerrar un ciclo contable
Ruta: Menú > CONTABILIDAD > PROCESOS.
Mayorizar:
1. En la tarjeta **Mayorizar** elija el **Periodo** y el **Ciclo**.
2. Presione **Mayorizar** y confirme. posMe traslada los movimientos de los comprobantes del ciclo a los saldos del libro mayor.
Cerrar ciclo:
1. En la tarjeta **Cerrar ciclo** elija el **Periodo** y el **Ciclo**.
2. Presione **Cerrar ciclo** y confirme.
Reglas del cierre: el ciclo anterior debe estar cerrado; debe existir el ciclo siguiente y no estar cerrado; los débitos y créditos del ciclo deben ser iguales. Al cerrar el último ciclo del periodo, el periodo también queda cerrado.
Después del cierre no se pueden registrar, modificar ni eliminar comprobantes de ese ciclo, ni registrar o anular facturas y otros documentos con fecha de ese periodo cerrado.
Notas: en **Ciclo** solo aparecen los ciclos abiertos; "Sin ciclos abiertos en este periodo" indica que todos sus ciclos ya están cerrados. Mayorice el ciclo antes de cerrarlo.
<!-- REVISAR: confirmar si el cierre exige mayorizar antes y qué comprobante de cierre genera -->

## Configurar los parámetros contables
Ruta: Menú > CONTABILIDAD > PARAMETROS.
Se abre **Parámetros contables** con estas tarjetas:
- **Cuentas principales**: código de la **Cuenta de Activo**, **Cuenta de Pasivo**, **Cuenta de Capital**, **Cuenta de Ingresos**, **Cuenta de Costos**, **Cuenta de Gastos** y **Cuentas de Resultado**.
- **Utilidades**: **Cuenta de Utilidad del periodo**, **Cuenta de Utilidades acumuladas** y **Fórmula de utilidades**.
- **Moneda y tipo de cambio**: **Moneda de la empresa**, **Moneda de reporte**, **Dólares compra** y **Dólares venta**.
- **Razones financieras**: **Razón del circulante**, **Endeudamiento**, **Utilidad mensual**, **Utilidad anual**, **Rentabilidad anual** y **Rentabilidad mensual**.
Presione **Guardar**.
Notas: el cierre de ciclo usa la cuenta de utilidades acumuladas. Cambie estos valores solo con su contador o con el soporte de posMe.
<!-- REVISAR: formato esperado de Fórmula de utilidades, de las monedas y de las razones financieras -->

## Indicadores contables
Ruta: Menú > CONTABILIDAD > INDICADORES.
Los indicadores son valores financieros calculados que posMe muestra, por ejemplo, en la aplicación móvil.
1. En **LISTA DE INDICADOR** presione **Nuevo**. Se abre **Nuevo indicador**.
2. En **Indicador** complete **Código**, **Nombre**, **Etiqueta** (texto que se muestra), **Orden**, **Prefijo** y **Posfijo** (por ejemplo C$ o %) y **Descripción**.
3. En **Fórmula** escriba el **Script** que calcula el valor.
4. Presione **Guardar**.
Para modificarlo ábralo en la lista (**Indicador #**); para darlo de baja presione **Eliminar**.
Notas: el **Script** es técnico; pídalo al equipo de soporte de posMe.
<!-- REVISAR: dónde más se muestran los indicadores y en qué lenguaje se escribe el Script -->

## Qué contiene el menú ACTIVOS FIJOS
Ruta: Menú > ACTIVOS FIJOS.
- **ACTIVOS F.**: catálogo de activos fijos.
- **ENT. ACTIVOS**: entradas de activos.
- **SAL. ACTIVOS**: salidas de activos.
- **DEPRECIACION**: depreciación de activos.
- **ACT VALORACION**: valoración de activos.
- **TRA. PIEZA**: traslado o transferencia de piezas.
- **REPORTES**: reportes de activos fijos.
Las listas tienen los botones **Vistas**, **Editar**, **Eliminar** y **Nuevo**. Seleccione la fila antes de presionar **Editar** o **Eliminar**; si no lo hace aparece "Seleccionar el Registro...".
Buscar en la lista:
- En ACTIVOS F., **Buscar en la lista…** filtra mientras escribe.
- En las demás opciones escriba en **Buscar por número…** y presione el botón de la lupa o Enter. No busca mientras escribe.
Notas: en el teléfono el botón **Guardar** está en la barra inferior y los botones **Buscar** abren la búsqueda en una ventana dentro de la misma pantalla. Lo que ve cada usuario depende de los permisos de su rol.
Ver también: Crear un activo fijo.

## Crear un activo fijo
Ruta: Menú > ACTIVOS FIJOS > ACTIVOS F. La lista se llama **LISTA DE ACTIVOS FIJOS**.
1. Presione **Nuevo**. Se abre **Activo Fijo**.
2. En la pestaña **Informacion General** complete **Nombre**, **Estado**, **Marca**, **Modelo**, **Categoria**, **Tipo**, **Es Foraneo** y **Descripcion**. Según la configuración de su empresa los nombres pueden cambiar o aparecer otros campos (por ejemplo **Color** o **Chasis No**).
3. En la pestaña **Ubicacion** complete **Pais**, **Departamento**, **Municipio**, **Direccion**, **Area**, **Proyecto**, **Asignado A.**, **Cliente**, **Sucursal** y **Duracion**. En **Area**, **Proyecto**, **Asignado A.** y **Cliente** use **Buscar** y **Limpiar**.
4. En la pestaña **Valores** complete **Tipo de Activo**, **Año**, **Fecha de Ingreso**, **Años de Utilidad**, **Moneda**, **Precio Inicial**, **Ratio**, **Tipo de Calculo**, **Monto de liquidacion** y **Monto Corriente**. **Fecha de Ingreso** abre vacía: selecciónela.
5. En la pestaña **Propiedades** complete los campos que se muestren.
6. Presione **Guardar** (en el teléfono, en la barra inferior).
Mensajes de validación: "Seleccionar la Categoria", "Seleccionar el Tipo" y "Escribir el Nombre".
<!-- REVISAR: significado de Ratio, Tipo de Calculo, Monto de liquidacion y Monto Corriente -->
Ver también: Modificar o eliminar un activo fijo.

## Modificar o eliminar un activo fijo
Ruta: Menú > ACTIVOS FIJOS > ACTIVOS F.
1. En la lista escriba en **Buscar en la lista…** para filtrar, seleccione la fila y presione **Editar**.
2. Cambie los datos en las pestañas **Informacion General**, **Ubicacion**, **Valores** y **Propiedades**.
3. Presione **Guardar** (en el teléfono, en la barra inferior).
Arriba tiene **Atras**, **Archivos**, **Eliminar** y **Guardar**. **Eliminar** pide confirmar "Desea eliminar este Registro...".
En la edición aparece además la pestaña **Expediente**, con el historial de órdenes de taller del activo.
Ver también: Crear un activo fijo.

## Registrar una entrada de activos
Ruta: Menú > ACTIVOS FIJOS > ENT. ACTIVOS. La lista se llama **LISTA DE ENTRADA DE ACTIVOS FIJOS**.
1. Presione **Nuevo**. Se abre **Entrada de Activo Fijo**.
2. En la tarjeta **Datos del documento** indique **Fecha**, **Estado** y **Causal**. Opcional: **Referencia 1**, **Referencia 2** y **Referencia 3**.
3. En la tarjeta **Asignación** elija con **Buscar** **Asignado A.**, **Area Asignada** y **Proyecto Asignado** (**Limpiar** borra lo elegido). Opcional: **Comentario**.
4. En la tarjeta **Activos** presione **Agregar activo** y elíjalo en la búsqueda. Repita por cada activo.
5. Presione **Guardar** (en el teléfono, en la barra inferior).
Quitar un activo: marque su casilla (en el teléfono, la casilla **Quitar**) y presione **Quitar marcados**.
Mensajes de validación:
- "Ingrese la Fecha" / "Seleccione el Colaborador" / "Seleccione el Area" / "Seleccione el Proyecto".
- "Seleccione Un Activo a Asignar" / "El Activo Fijo ya existe en el detalle".
Para modificarla, selecciónela en la lista y presione **Editar**. Arriba tiene **Atras**, **Nuevo**, **Archivos**, **Imprimir**, **Eliminar** y **Guardar**.
<!-- REVISAR: opciones y uso de Causal; efecto de pasar el Estado a APLICADO -->

## Registrar una salida de activos
Ruta: Menú > ACTIVOS FIJOS > SAL. ACTIVOS. La lista se llama **LISTA DE SALIDAS DE ACTIVOS FIJOS**.
1. Presione **Nuevo**. Se abre **Salida de Activo Fijo**.
2. En la tarjeta **Datos del documento** indique **Fecha**, **Estado** y **Causal**. Opcional: **Referencia 1**, **Referencia 2** y **Referencia 3**.
3. En la tarjeta **Retiro** elija con **Buscar** **Retirado de**, **Area de Retiro** y **Proyecto de Retiro** (**Limpiar** borra lo elegido). Opcional: **Comentario**.
4. En la tarjeta **Activos** presione **Agregar activo** y elíjalo en la búsqueda. Repita por cada activo.
5. Presione **Guardar** (en el teléfono, en la barra inferior).
Quitar un activo: marque su casilla (en el teléfono, la casilla **Quitar**) y presione **Quitar marcados**.
Mensajes de validación:
- "Ingrese la Fecha" / "Seleccione el Colaborador" / "Seleccione el Area" / "Seleccione el Proyecto".
- "Seleccione Un Activo a Retirar" / "El Activo Fijo ya existe en el detalle".
Para modificarla, selecciónela en la lista y presione **Editar**. Arriba tiene **Atras**, **Nuevo**, **Archivos**, **Imprimir**, **Eliminar** y **Guardar**.
<!-- REVISAR: opciones y uso de Causal; efecto de pasar el Estado a APLICADO -->

## Registrar la depreciación de activos
Ruta: Menú > ACTIVOS FIJOS > DEPRECIACION. La lista se llama **LISTA DE DEPRECIACION DE ACTIVOS FIJOS**.
1. Presione **Nuevo**. Se abre **Depreciación de Activo Fijo**.
2. En la tarjeta **Datos del documento** indique **Fecha** y **Estado**. Opcional: **Referencia 1**, **Referencia 2**, **Referencia 3** y **Comentario**.
3. En la tarjeta **Período y monto** indique **Año**, **Mes** y **Moneda**. **Monto Total** no se escribe a mano.
4. En la tarjeta **Activos** presione **Agregar activo** y elíjalo en la búsqueda. Escriba el **Ratio** de cada activo; **Monto corriente** y **Monto de liquidación** solo se muestran.
5. Presione **Guardar** (en el teléfono, en la barra inferior).
Quitar un activo: marque su casilla (en el teléfono, la casilla **Quitar**) y presione **Quitar marcados**.
Mensajes de validación:
- "Ingrese la Fecha" / "Seleccione el Año" / "Seleccione el Mes" / "Seleccione Un Activo a Depreciar".
- "El Ratio no puede ser cero o vacio" / "El Ratio no puede ser mayor que la liquidacion".
- "El Ratio mas el Monto Corriente no pueden ser mayor que la liquidacion".
- "El Activo Fijo ya existe en el detalle".
Para modificarla, selecciónela en la lista y presione **Editar**. Arriba tiene **Atras**, **Nuevo**, **Archivos**, **Imprimir**, **Eliminar** y **Guardar**.
<!-- REVISAR: significado de Ratio; efecto de pasar el Estado a APLICADO -->

## Registrar la valoración de activos
Ruta: Menú > ACTIVOS FIJOS > ACT VALORACION. La lista se llama **LISTA DE VALORACION DE ACTIVOS FIJOS**.
1. Presione **Nuevo**. Se abre **Valoración de Activo Fijo**.
2. En la tarjeta **Datos del documento** indique **Fecha** y **Estado**. Opcional: **Referencia 1**, **Referencia 2**, **Referencia 3** y **Comentario**.
3. En la tarjeta **Período y monto** indique **Año**, **Mes** y **Moneda**. **Monto Total** no se escribe a mano.
4. En la tarjeta **Activos** presione **Agregar activo** y elíjalo en la búsqueda. Escriba el **Ratio** de cada activo; **Monto corriente** y **Monto de liquidación** solo se muestran.
5. Presione **Guardar** (en el teléfono, en la barra inferior).
Quitar un activo: marque su casilla (en el teléfono, la casilla **Quitar**) y presione **Quitar marcados**.
Mensajes de validación:
- "Ingrese la Fecha" / "Seleccione el Año" / "Seleccione el Mes" / "Seleccione Un Activo a Valorar".
- "El Ratio no puede ser cero o vacio" / "El Activo Fijo ya existe en el detalle".
Para modificarla, selecciónela en la lista y presione **Editar**. Arriba tiene **Atras**, **Nuevo**, **Archivos**, **Imprimir**, **Eliminar** y **Guardar**.
<!-- REVISAR: significado de Ratio; efecto de pasar el Estado a APLICADO -->

## Trasladar piezas entre activos (traslado o transferencia de piezas)
Ruta: Menú > ACTIVOS FIJOS > TRA. PIEZA. La lista se llama **LISTA DE TRANSFERENCIA DE PIEZAS**.
1. Presione **Nuevo**. Se abre **Transferencia de Piezas**.
2. En la tarjeta **Datos del documento** indique **Fecha** y **Estado**. Opcional: **Referencia 1**, **Referencia 2** y **Comentario**.
3. En la tarjeta **Activos y responsable** elija con **Buscar** **Activo Origen** y **Activo Destino** (al menos uno) y **Tecnico**. **Limpiar** borra lo elegido. Según la configuración de su empresa **Tecnico** puede tener otro nombre.
4. En la tarjeta **Piezas** presione **Agregar pieza** y complete **Nombre de la pieza**, **Cantidad**, **Acción** y **Comentario**. Repita por cada pieza.
5. Presione **Guardar** (en el teléfono, en la barra inferior).
Quitar una pieza: márquela y presione **Quitar marcadas**.
Mensajes de validación:
- "Ingrese la Fecha" / "Seleccione el Estado" / "Agregue al menos una pieza".
- "Seleccione una accion para cada pieza" / "Seleccione el nombre de cada pieza".
- "Seleccione al menos un Activo (Origen o Destino)".
Para modificarla, selecciónela en la lista y presione **Editar**. Arriba tiene **Atras**, **Nuevo**, **Eliminar** y **Guardar**.
<!-- REVISAR: significado de cada Acción; efecto de pasar el Estado a APLICADO -->

## Qué contiene el menú PLANILLA
Ruta: Menú > PLANILLA.
- **INICIO**: indicadores del mes (tardanzas, salidas tempranas, horas extra, permisos y asistencia) con gráficos. Es solo consulta.
- **P. PLANILLA**: planillas de pago.
- **ADELANTOS**: adelantos a colaboradores.
- **LIQUIDACION**: liquidación de colaboradores.
- **PERMISO**: permisos de colaboradores.
- **HORAS**: horas trabajadas, llegadas tarde, permisos, horas extra, monto adeudado y total a pagar de un colaborador en un rango de fechas. Es una consulta: no tiene **Nuevo**, **Editar** ni **Eliminar**.
Seleccione la fila de la lista y presione **Editar** para abrir un registro; si no selecciona una aparece "Seleccionar el Registro...". Para crear uno presione **Nuevo**. En ADELANTOS, LIQUIDACION y PERMISO, **Eliminar** pide confirmar "Desea eliminar este Registro...". P. PLANILLA no tiene botón **Eliminar** en la lista.
Buscar en la lista:
- En P. PLANILLA, **Buscar en la lista…** filtra la lista cargada mientras escribe.
- En ADELANTOS, LIQUIDACION y PERMISO escriba en **Buscar por número…** y presione el botón de la lupa o Enter.
Al editar, las cuatro pantallas tienen arriba solo **Atrás** y **Guardar**.
Notas: en el teléfono el botón **Guardar** está en la barra inferior y los botones **Buscar** abren la búsqueda en una ventana dentro de la misma pantalla. Lo que ve cada usuario depende de los permisos de su rol.
Ver también: Ver el inicio de planilla: indicadores del mes (dashboard de asistencia), Crear una planilla de pago, Registrar adelantos a colaboradores, Registrar la liquidación de un colaborador, Registrar un permiso de un colaborador, Ver las horas trabajadas de un colaborador (entradas, salidas y costo por hora).

## Crear una planilla de pago
Ruta: Menú > PLANILLA > P. PLANILLA. La lista se llama **LISTA DE PLANILLAS**.
1. Presione **Nuevo**. Se abre **PLANILLA:#**.
2. En la tarjeta **Datos de la planilla** indique **Ciclo**, **Quincena**, **Fecha de registro**, **Fecha de inicio**, **Fecha de fin**, **Nombre** y **Estado**. Al elegir el ciclo y la quincena se proponen el inicio y el fin (1 al 15, 16 a fin de mes o el mes completo); puede cambiarlos.
3. En la tarjeta **Clasificación** indique **Tipo** y **Moneda**.
4. Opcional: en la tarjeta **Comentario** escriba la **Descripción**.
5. En la tarjeta **Colaboradores** presione **Agregar colaborador** y elíjalo en la búsqueda. Repita por cada colaborador. La lista muestra de cada colaborador sus iniciales, su nombre, su **Código** y el **Salario neto** con el símbolo de la moneda de la planilla. En el teléfono cada colaborador se ve como una tarjeta.
6. En cada colaborador presione **Editar** (o toque su nombre). Se abre una ventana con su nombre y código, el **Salario neto a pagar** y el total de **Ingresos** y **Deducciones**. Complete **Comisión**, **Bono quincenal**, **Adelantos**, **Deducción por préstamos** y **Deducción por llegada tarde**; el salario neto se recalcula mientras escribe. Los campos marcados **auto** no se escriben a mano (**INSS laboral (7%)**, **IR**, **INSS patronal (21.5%)**, **Ahorro**, **Vacaciones acumuladas (días)** y, al agregar el colaborador, **Salario quincenal**). Presione **Aplicar cambios** para conservarlos o **Cancelar** para dejar los valores como estaban. Vea de dónde sale cada monto en "Montos propuestos en la planilla".
7. Revise la tarjeta **Resumen**, con todos los conceptos de cada colaborador y el **TOTAL GENERAL**, y presione **Guardar** (en el teléfono, en la barra inferior).
Quitar un colaborador: marque su casilla (en el teléfono, la casilla **Quitar**) y presione **Quitar marcados**.
No se puede guardar una planilla sin fechas ni sin colaboradores.
Mensajes de validación: "Ingrese el Nombre", "Agregue al menos un colaborador" y "El Colaborador ya existe en el detalle".
Para modificarla, selecciónela en la lista y presione **Editar**.
<!-- REVISAR: uso de Tipo; cómo se calculan Ahorro e IR -->
Montos propuestos en la planilla: **Comisión**, **Adelantos**, **Deducción por préstamos** y **Deducción por llegada tarde** se llenan solos según las fechas de inicio y fin, y siempre se pueden cambiar. El botón de lista junto a cada campo abre en otra pestaña la tabla con el detalle del monto.
- **Comisión**: comisiones de las facturas del colaborador en el periodo.
- **Adelantos**: saldo pendiente de sus adelantos aplicados con fecha hasta el fin del periodo.
- **Deducción por préstamos**: cuotas pendientes que vencen hasta la fecha de fin, de los créditos del cliente que tiene la misma cédula que el colaborador. Si no tiene deuda queda en 0. Lo que debe en otra moneda no se incluye; se muestra un aviso.
- **Deducción por llegada tarde**: solo las tardanzas del periodo; las ausencias no se incluyen.
- **Salario quincenal**: costo por hora del colaborador por 120 horas.
Al guardar la planilla en estado APLICADO, por cada colaborador:
- Se suman las vacaciones ganadas en el periodo (2.5 días por mes, salvo que su empresa use otro valor).
- La deducción por préstamos se registra como un abono en CxC. Ese abono no sale en el cierre de caja porque no entra dinero a la caja.
- Se rebaja el saldo de sus adelantos, del más antiguo al más reciente. El que llega a 0 queda **Pagado**.
Si un colaborador tiene un problema no se aplica nada y el mensaje indica quién es. Pasa cuando la deducción supera lo que debe, cuando se cobra un préstamo y no hay un cliente con su cédula, o cuando ya fue pagado en otra planilla con fechas que se cruzan.
Una planilla APLICADA ya no se puede editar.
Ver también: Registrar adelantos a colaboradores.

## Registrar adelantos a colaboradores
Ruta: Menú > PLANILLA > ADELANTOS. La lista se llama **LISTA DE ADELANTOS**.
1. Presione **Nuevo**. Se abre **ADELANTO:#**.
2. En la tarjeta **Datos del adelanto** indique **Ciclo**, **Fecha** (día en que se entregó el adelanto; propone hoy) y **Estado**.
3. En la tarjeta **Clasificación** indique **Tipo** y toque el cuadro de la **Moneda**.
4. Opcional: en la tarjeta **Comentario** escriba la **Descripción**.
5. En la tarjeta **Colaboradores** presione **Agregar colaborador**, elíjalo en la búsqueda y escriba el **Monto**. Repita por cada colaborador.
6. Revise el **Total** en la tarjeta **Resumen** y presione **Guardar** (en el teléfono, en la barra inferior).
Quitar un colaborador: marque su casilla (en el teléfono, la casilla **Quitar**) y presione **Quitar marcados**.
**Pagado** y **Saldo pendiente** son informativos en cada colaborador: no se escriben en esta pantalla. Un adelanto nuevo inicia en No y con el saldo igual al monto.
El adelanto se descuenta en P. PLANILLA: al aplicar la planilla baja el saldo pendiente y, si llega a 0, queda **Pagado** en Sí. Solo se descuentan los adelantos en estado APLICADO.
Un adelanto APLICADO solo se puede consultar; no se puede editar ningún dato.
No se puede guardar un adelanto sin fecha, sin colaboradores ni con un **Monto** en 0.
Mensajes de validación: "Ingrese la fecha del adelanto", "Agregue al menos un colaborador", "Ingrese el monto de cada colaborador" y "El Colaborador ya existe en el detalle".
Para modificarlo, selecciónelo en la lista y presione **Editar**.
<!-- REVISAR: uso de Ciclo y Tipo -->
Ver también: Crear una planilla de pago.

## Registrar la liquidación de un colaborador
Ruta: Menú > PLANILLA > LIQUIDACION. La lista se llama **LISTA DE LIQUIDACIÓN**.
1. Presione **Nuevo**. Se abre **LIQUIDACIÓN:#**.
2. En la tarjeta **Colaborador**, en **Colaborador** use **Buscar** y **Limpiar**; el campo muestra el código y el nombre. Se muestran también **Código**, **Nombre Completo** y **Área**. En **Estado** toque el cuadro: una liquidación nueva inicia en **REGISTRADO**. **Liquidación Neta** se muestra y no se escribe a mano.
3. En la tarjeta **Trabajo** indique **Fecha de Fin** (propone hoy) y revise **Salario pendiente desde**: propone el día siguiente a la última planilla aplicada del colaborador o, si no hay una reciente, el primer día del mes. **Fecha de Inicio**, **Años Laborados**, **Salario Devengado (mensual)** y **Vacaciones Acumuladas** no se escriben a mano.
4. En la tarjeta **Ingresos** complete **Comisión** y **Bono**. **Salario Proporcional**, **Ahorro Acumulado**, **Pago Vacaciones Acumuladas**, **Pago por mes 13** y **Pago por Antigüedad** no se escriben a mano.
5. En la tarjeta **Deducciones** complete **Préstamos**, **Llegadas Tarde** y **Adelantos**. **INSS**, **IR** e **IR Por Vacaciones** no se escriben a mano.
6. Presione **Guardar** (en el teléfono, en la barra inferior).
Los campos en verde son los que se pueden escribir. Los demás se calculan solos.
Montos propuestos en la liquidación: **Comisión**, **Préstamos**, **Llegadas Tarde** y **Adelantos** se llenan solos con lo pendiente, igual que en la planilla de pago, y se pueden cambiar. Si hay algo pendiente aparece un botón verde junto al campo; abre en otra pestaña la tabla con el detalle.
- En **Préstamos** se propone toda la deuda del colaborador. Si la liquidación no alcanza, se propone solo lo que ajuste y debajo del campo se ve cuánto quedará pendiente en CxC.
- **Salario Devengado (mensual)**: costo por hora del colaborador por 240 horas.
- **Salario Proporcional**: salario de los días entre **Salario pendiente desde** y **Fecha de Fin**, con meses de 30 días. El **INSS** y el **IR** se calculan sobre esos mismos días.
Al guardar la liquidación en estado APLICADO:
- Los préstamos se registran como un abono en CxC, que no sale en el cierre de caja.
- Se rebaja el saldo de los adelantos; el que llega a 0 queda **Pagado**.
- Las vacaciones acumuladas del colaborador quedan en 0, porque la liquidación las paga.
- La **Fecha de Fin** queda como fecha de baja en la ficha del colaborador.
No se aplica nada, y el mensaje indica el motivo, si la deducción supera lo que debe el colaborador, si se cobra un préstamo y la liquidación neta queda negativa, o si sus vacaciones cambiaron después de calcularla (búsquelo de nuevo para recalcular).
Una liquidación APLICADA solo se puede consultar; no se puede editar.
Mensajes de validación: "Seleccione el colaborador", "Elija la fecha de fin", "Elija desde qué fecha está pendiente el salario", y "El dato ... no es una entrada Válida" si un monto no es válido.
Para modificarla, selecciónela en la lista y presione **Editar**.
<!-- REVISAR: base legal de mes 13, antigüedad e IR por vacaciones -->

## Registrar un permiso de un colaborador
Ruta: Menú > PLANILLA > PERMISO. La lista se llama **LISTA DE PERMISOS**.
1. Presione **Nuevo**. Se abre **PERMISO:#**.
2. En la tarjeta **Colaborador**, en **Colaborador** use **Buscar** y **Limpiar**; el campo muestra el código y el nombre. Se muestran también **Código**, **Nombre Completo** y **Área**.
3. En la tarjeta **Detalles del permiso** indique **Tipo de Permiso**, **Fecha y hora de Inicio**, **Fecha y hora de Fin**, **Fecha de Integración** y **Estado**. Al lado de cada calendario escriba la hora; si la deja vacía se guarda 00:00. **Días** no se escribe a mano: se calcula solo con las fechas, las horas y el horario del colaborador, y puede llevar decimales.
   - Días completos: 00:00 en las dos horas; incluye el día final (lunes 00:00 a miércoles 00:00 = 3 días).
   - Unas horas: hora de inicio y de fin del mismo día (ej. cita de 08:00 a 09:30). **Días** sale en decimales: horas del permiso dentro del horario ÷ horas de trabajo de ese día, sin el almuerzo (en una jornada de 8 horas, 4 horas = 0.50). Si el colaborador no tiene horario se usan 8 horas. La lista de permisos muestra el mismo valor.
   - **Estado**: REGISTRADO = solicitud; APLICADO = aprobado.
4. Opcional: escriba la **Nota**. Según la configuración de su empresa este campo puede tener otro nombre.
5. Presione **Guardar** (en el teléfono, en la barra inferior).
Mensajes de validación:
- "Seleccione el colaborador".
- "Indique la hora de inicio y la hora de fin, o deje ambas vacías".
- "La Fecha Final del Permiso Está Mal Configurada".
- "La Fecha de Integración del Colaborador Está Mal Configurada".
Para modificarlo, selecciónelo en la lista y presione **Editar**; la fecha y la hora guardadas vuelven a aparecer.
Notas: **Tipo de Permiso** incluye, entre otros, **Permiso por luto**, **Permiso justificado** y **Permiso con deduccion de salario**; la lista depende del catálogo de su empresa.
<!-- REVISAR: resto de opciones de Tipo de Permiso; significado de Fecha de Integración -->
Ver también: Aprobar o rechazar un permiso: cuándo cuenta en las horas; Permiso con goce, sin goce y vacaciones (saldo de vacaciones).

## Aprobar o rechazar un permiso: cuándo cuenta en las horas
Ruta: Menú > PLANILLA > PERMISO.
Un permiso en estado **REGISTRADO** es solo una solicitud: no cambia las horas del colaborador. Si ese día no vino, en PLANILLA > HORAS sigue saliendo **Ausente** o con horas perdidas.
1. Aprobar: seleccione el permiso, presione **Editar**, cambie el **Estado** a **APLICADO** y presione **Guardar**. Desde ese momento PLANILLA > **HORAS** toma en cuenta el permiso en los días y horas que cubre.
2. Rechazar: mientras está en REGISTRADO, selecciónelo en la lista, presione **Eliminar** y confirme "Desea eliminar este Registro...".
Qué hace un permiso aprobado en el reporte de horas:
- El tiempo del horario cubierto por el permiso en que el colaborador no estuvo deja de ser tardanza, salida temprana o falta.
- Si el permiso es al inicio de la jornada, la hora de entrada se corre al final del permiso (permiso de 08:00 a 09:30: entrar a las 09:30 es puntual). Igual con un permiso al final de la jornada y la hora de salida.
- Lo que pase del permiso sí cuenta como tardanza o salida temprana.
- Si cubre toda la jornada, el día sale **Permiso** (o **Vacaciones**) con el nombre del permiso al lado.
Restricciones: un permiso APLICADO ya no se puede editar ni eliminar.
Ver también: Registrar un permiso de un colaborador; Permiso con goce, sin goce y vacaciones (saldo de vacaciones); Estado del día en el reporte de horas (Completo, Tarde, Salida temprana, Permiso, Vacaciones).

## Permiso con goce, sin goce y vacaciones (saldo de vacaciones)
Ruta: Menú > PLANILLA > PERMISO > campo **Tipo de Permiso**.
El **Tipo de Permiso** define cómo se paga el tiempo del permiso, según la configuración de su empresa:
- Con goce de salario: las horas del permiso se pagan. En PLANILLA > HORAS se ven en **H. permiso c/goce** y suman al **Total a pagar**.
- Sin goce de salario: las horas no se pagan, pero no cuentan como falta ni como monto adeudado. Se ven en **H. permiso s/goce**.
- Algunos tipos pueden pagar solo una parte (por ejemplo, la mitad): esa parte va a con goce y el resto a sin goce.
- El tiempo de almuerzo que cubre el permiso no se paga.
Vacaciones: si el tipo es de vacaciones, al pasar el permiso a **APLICADO** (o al guardarlo nuevo ya en APLICADO) se descuentan sus **Días** de las **Vacaciones Acumuladas** del colaborador. En el reporte de horas el día sale **Vacaciones**.
Si el saldo no alcanza, el permiso no se guarda y aparece "EL COLABORADOR SOLO TIENE ... DIAS DE VACACIONES Y EL PERMISO ES DE ... DIAS". Si el permiso no tiene días: "INDIQUE LOS DIAS DE VACACIONES DEL PERMISO".
Notas: un permiso APLICADO no se puede eliminar, así que los días descontados no se devuelven solos. Revise las fechas antes de aplicarlo.
<!-- REVISAR: qué tipos son con goce, sin goce, parciales o de vacaciones lo configura soporte en el catálogo de cada empresa; sin esa configuración todos los tipos son con goce -->
Ver también: Aprobar o rechazar un permiso: cuándo cuenta en las horas; Resumen del reporte de horas y total a pagar.

## Qué contiene el menú de colaboradores (RRHH)
Ruta: Menú > RRHH > **COLABORADORES**, **ASIS. COL**, **RELOJES BIOMETRICOS**, **GPS**, **TASK** y **CONFIGURACION DE HORARIOS**.
- **COLABORADORES**: datos de cada colaborador y un resumen del horario que le aplica.
- **ASIS. COL**: asistencia de los colaboradores (entradas y salidas).
- **RELOJES BIOMETRICOS**: relojes de marcación (huella, rostro o tarjeta) conectados a posMe; sus marcas crean la asistencia solas.
- **GPS**: ubicación de los colaboradores en el mapa.
- **TASK**: tareas de los colaboradores, en lista o en tablero Kanban.
- **CONFIGURACION DE HORARIOS**: horario por día (tramos) del GENERAL, de cada departamento y de cada colaborador, desde qué fecha rige cada uno, y feriados.
En COLABORADORES, ASIS. COL y TASK seleccione la fila de la lista y presione **Editar**; si no selecciona una aparece "Seleccionar el Registro...". Para crear uno presione **Nuevo**. **Eliminar** pide confirmar "Desea eliminar este Registro...".
Buscar en la lista: en ASIS. COL y TASK escriba en **Buscar por número…** y presione el botón de la lupa o Enter. La lista de COLABORADORES no tiene buscador.
Notas: en el teléfono **Guardar** está en la barra inferior y **Buscar** abre la búsqueda en una ventana. Lo que ve cada usuario depende de los permisos de su rol.
<!-- REVISAR: menú RRHH confirmado en una BD; falta confirmar RELOJES BIOMETRICOS en cada compañía -->
Ver también: Crear un colaborador, Registrar la asistencia de un colaborador, Ver las horas trabajadas de un colaborador (entradas, salidas y costo por hora), Conectar un reloj biométrico, Ver la ubicación de los colaboradores en el mapa (GPS), Crear una tarea para un colaborador, Configurar el horario de trabajo por departamento (CONFIGURACION DE HORARIOS).

## Crear un colaborador
Ruta: Menú > COLABORADORES. La lista (**LISTA DE COLABORADORES**) puede tener otro nombre según la configuración de su empresa.
1. Presione **Nuevo**. Se abre **CODIGO:#** con los datos en tarjetas.
2. En la tarjeta **Datos personales** indique **Primer Nombre**, **Apellidos**, **Tipo Identificacion**, **Identificacion** e **INSS**.
3. En la tarjeta **Su trabajo** indique **Estado**, **Clasificacion**, **Contrato**, **Grado**, **Departamento de la empresa** y **Area**. En **Jefe Inmediato** use **Buscar** y **Limpiar**. **Fecha Inicio** trae la de hoy. Indique **Fecha Fin** si corresponde.
4. En la tarjeta **Dónde vive** indique **Pais**, **Departamento del pais**, **Municipio** y **Direccion**.
5. En la tarjeta **Pago y vacaciones** escriba el **Salario neto mensual** o el **Costo/H** (costo por hora): uno calcula el otro. **Vacaciones Acumuladas** no se escribe a mano.
6. La tarjeta **Horario** solo avisa "El horario se asigna después de guardar, desde Configuración de horarios."; mientras tanto usa el de su departamento o el GENERAL.
7. Opcional: en la tarjeta **Referencias** complete **Referencia1** y **Referencia2**. Según la configuración de su empresa, **Referencia1** puede tener otro nombre.
8. Opcional: complete las tarjetas **Teléfonos** y **Correos**.
9. Presione **Guardar**.
Mensajes de validación:
- "Seleccionar el Pais" / "Seleccionar el Departamento" / "Seleccionar el Municipio".
- "Escribir la Identificacion" / "Escribir el Nombre".
<!-- REVISAR: uso de Clasificacion, Contrato, Grado y Referencia2; cálculo de Vacaciones Acumuladas -->
Ver también: Configurar el horario propio de un colaborador (pestaña Por colaborador), Agregar teléfonos y correos de un colaborador, Modificar o eliminar un colaborador.

## Modificar o eliminar un colaborador
Ruta: Menú > COLABORADORES.
1. Seleccione el colaborador en la lista y presione **Editar**. Arriba tiene **Atras**, **Eliminar** y **Guardar**.
2. Cambie los datos en las tarjetas y presione **Guardar** (en el teléfono, en la barra inferior).
Horario: la tarjeta **Horario** solo muestra el horario que le aplica; para cambiarlo presione **Editar horario**. Sin **Departamento de la empresa** usa el horario GENERAL.
Si cambia el **Departamento de la empresa** o el **Costo/H**, la ficha pide desde qué fecha rige: vea Cambiar el departamento o el costo por hora de un colaborador desde una fecha.
Salario: en **Pago y vacaciones** escriba el **Salario neto mensual** o el **Costo/H**.
Archivos: en la tarjeta **Archivos** presione **Abrir archivos**. Esta tarjeta solo aparece al editar.
Eliminar: use **Eliminar** en la lista o al editar, y confirme "Desea eliminar este Registro...". Si aparece "No es posible eliminar el colaborador, edite el nombre", ese colaborador no se puede eliminar; solo se puede editar.
Según la configuración de su empresa también aparece el botón **Url Menu**.
Reloj: en la tarjeta **Reloj biométrico** indique **PIN o contraseña del reloj** y **Rol dentro del reloj** (ver Asignar la contraseña y el rol del colaborador en el reloj biométrico).
<!-- REVISAR: uso de Url Menu (datos de acceso al menú digital) y qué colaborador produce el mensaje de que no se puede eliminar -->
Ver también: Crear un colaborador, Cambiar el departamento o el costo por hora de un colaborador desde una fecha, Ver el horario de un colaborador en su ficha (Editar horario), Agregar teléfonos y correos de un colaborador, Calcular el costo por hora desde el salario neto mensual.

## Moverse entre las secciones de la ficha del colaborador (barra lateral en computadora)
Ruta: Menú > RRHH > COLABORADORES > **Nuevo** o **Editar**.
En computadora (ventana de 992 px de ancho o más) la ficha no se recorre con el scroll: a la izquierda hay una barra fija con un botón por sección, con su ícono y color.
1. Al abrir la ficha se ve la sección **Datos personales**.
2. Presione el botón de la sección que quiere ver o configurar: **Datos personales**, **Su trabajo**, **Dónde vive**, **Pago y vacaciones**, **Horario**, **Referencias**, **Reloj biométrico**, **Teléfonos**, **Correos** o **Archivos** (este último solo al editar). Se muestra solo esa sección.
3. Para ver todas las secciones juntas, como antes, presione **Ver todo** al final de la barra.
4. Presione **Guardar**. Se guardan los datos de todas las secciones, también las que no están a la vista: no se pierde nada al cambiar de sección.
Errores al guardar: si falta un dato obligatorio (país, departamento, municipio, identificación o nombre) o la contraseña del reloj no es válida, se abre sola la sección con el error y su botón se marca en rojo con un "!".
En teléfono o en una ventana angosta no aparece la barra: todas las secciones se ven una debajo de otra con scroll y **Guardar** está en la barra inferior. Si achica la ventana de la computadora, la ficha cambia sola a ese modo.
Ver también: Crear un colaborador, Modificar o eliminar un colaborador.

## Calcular el costo por hora desde el salario neto mensual
Ruta: Menú > RRHH > COLABORADORES > **Nuevo** o **Editar** > tarjeta **Pago y vacaciones**.
1. Escriba el **Salario neto mensual** del colaborador.
2. El sistema llena solo el **Costo/H** = salario neto ÷ 240 (30 días × 8 h), con 4 decimales.
3. Revise la tarjeta de color **Costo por hora**: muestra el Costo/H en grande y los montos **Mensual**, **Quincenal** (mensual ÷ 2), **Semanal** (Costo/H × 8 × 7) y **Diario** (Costo/H × 8).
4. Presione **Guardar**.
También funciona al revés: si escribe el **Costo/H**, el **Salario neto mensual** se recalcula (Costo/H × 240).
Notas: el salario neto no se guarda; se guarda el **Costo/H**. Al editar, el salario neto aparece calculado desde el Costo/H. Con Costo/H vacío o en 0 la tarjeta se ve en gris con 0.00. Al editar, si el Costo/H cambia aparece **El nuevo costo por hora rige desde**.
Ver también: Cambiar el departamento o el costo por hora de un colaborador desde una fecha, Crear un colaborador, Modificar o eliminar un colaborador, Ver las horas trabajadas de un colaborador (entradas, salidas y costo por hora).

## Cambiar el departamento o el costo por hora de un colaborador desde una fecha
Ruta: Menú > RRHH > COLABORADORES > **Editar**.
Use esto cuando el colaborador pasa a otro departamento de la empresa o le cambia el salario. Los días anteriores a la fecha conservan el departamento y el costo que tenían.
1. Cambie el **Departamento de la empresa** (tarjeta **Su trabajo**), o el **Costo/H** o el **Salario neto mensual** (tarjeta **Pago y vacaciones**).
2. Debajo aparece **El nuevo departamento rige desde** o **El nuevo costo por hora rige desde**. Trae la fecha de hoy; cámbiela si el cambio empezó antes. No puede ser futura.
3. Lea el aviso, si aparece:
   - Fecha pasada: se recalculan las horas y los montos desde esa fecha hasta hoy.
   - "El historial tiene cambios posteriores a esa fecha...": esos cambios se reemplazan con el valor nuevo.
4. Presione **Guardar**.
Deshacer: vuelva a poner el valor anterior con la misma fecha y guarde.
Historial: **Historial de departamento** e **Historial de costo por hora** muestran cada valor y desde cuándo rige ("Desde el inicio" o "Desde el ..."); el actual dice "(vigente)". Son solo de lectura.
Ejemplo: el costo era 50 y sube a 60 desde el 2027-01-16. En PLANILLA > HORAS, del 1 al 15 se calcula con 50 y desde el 16 con 60.
Notas: al crear un colaborador no se pide la fecha. Si vuelve a dejar el valor que ya estaba guardado, la fecha desaparece.
Ver también: Modificar o eliminar un colaborador; Varios horarios o costos en el mismo rango del reporte de horas; Cambiar el horario desde una fecha (Vigente desde).

## Ver la lista de colaboradores (colores y tarjetas de resumen)
Ruta: Menú > RRHH > COLABORADORES.
- Arriba hay un encabezado de colores con los botones **Nuevo**, **Editar** y **Eliminar**, también en colores.
- Tres tarjetas de resumen: **Colaboradores** (total de la lista), **Departamentos** (cuántos distintos) e **Ingresos este año** (colaboradores que entraron este año).
- Junto al nombre aparece un avatar con las iniciales del colaborador.
- El departamento se ve en una pastilla de color; el mismo departamento siempre tiene el mismo color, que también marca la franja de color de la fila.
- El código y la fecha de ingreso se ven como insignias.
Notas: los colores son solo visuales; no cambian los datos. Para editar, seleccione la fila y presione **Editar**.
Ver también: Crear un colaborador, Modificar o eliminar un colaborador.

## Ver el horario de un colaborador en su ficha (Editar horario)
Ruta: Menú > RRHH > COLABORADORES > **Editar** > tarjeta **Horario**.
La ficha ya no edita el horario: muestra el que rige hoy y se usa en PLANILLA > **HORAS**.
- **Origen**: **Propio** (tiene horario propio), **Departamento** (usa el de su departamento), **General** (su departamento no tiene horario: usa el GENERAL de la empresa) o **Sin horario** (ni su departamento ni la empresa tienen horario ese año).
- Una línea por día con sus tramos en formato de 12 horas (ej. 10:00 A.M. - 09:00 P.M.), con la etiqueta **A.M.** (amarilla) o **P.M.** (azul), y las horas del día. Si no hay tramos: "Sin tramos de horario asignados."
- **Horas semanales** y "Tolerancia: N min en cada tramo."
- Si aparece "Horario anterior convertido a tramos: revíselo y guárdelo en Configuración de horarios.", ábralo y guárdelo allí.
Para cambiarlo:
1. Presione **Editar horario**. Se abre RRHH > CONFIGURACION DE HORARIOS en otra pestaña, en **Por colaborador**, con el colaborador ya abierto.
2. Presione **Cambiar horario desde una fecha** (o **Corregir este horario** si se digitó mal), haga el cambio y guárdelo en esa pestaña. Allí también está el historial.
3. Vuelva a la ficha y recárguela para ver el resumen nuevo.
Si cambia el **Departamento de la empresa**, indique desde cuándo rige y guarde la ficha para ver el horario que le aplica.
Al crear un colaborador la tarjeta dice "El horario se asigna después de guardar, desde Configuración de horarios.".
Ver también: Configurar el horario propio de un colaborador (pestaña Por colaborador); Cambiar el horario desde una fecha (Vigente desde); Configurar el horario de trabajo por departamento (CONFIGURACION DE HORARIOS).

## Agregar teléfonos y correos de un colaborador
Ruta: Menú > COLABORADORES > Nuevo o Editar.
Agregar un teléfono:
1. En la tarjeta **Teléfonos** presione **Agregar**. Se abre **Agregar teléfono**.
2. Indique **Tipo** y **Telefono**, y marque **Es Primario** si corresponde.
3. Presione **Aceptar** (o **Cancelar** para salir sin agregarlo).
Agregar un correo:
1. En la tarjeta **Correos** presione **Agregar**. Se abre **Agregar correo**.
2. Escriba el **E-Mail** y marque **Es Primario** si corresponde.
3. Presione **Aceptar** (o **Cancelar** para salir sin agregarlo).
Quitar: marque la casilla de la fila y presione **Eliminar** en esa misma tarjeta.
Presione **Guardar** en la pantalla del colaborador para conservar los cambios.
Restricciones: el teléfono y el correo no aceptan vacío. Si los deja en blanco aparece "Escriba el número de teléfono." o "Escriba el correo.".

## Registrar la asistencia de un colaborador
Ruta: Menú > RRHH > ASIS. COL. La lista se llama **LISTA DE ASISTENCIA COLABORADOR**.
Cada asistencia es una marca: registre una para la entrada y otra para la salida.
La lista muestra **Numero**, **Fecha** (fecha y hora de la marca, con la etiqueta **A.M.** (amarilla) o **P.M.** (azul)), **Estado**, **Colaborador** y **Tipo**.
1. Presione **Nuevo**. Se abre **ASISTENCIA:#**.
2. Primero complete la tarjeta **Registro**: **Fecha y hora** (traen la fecha de hoy y la hora actual; cámbielas si la marca fue en otro momento), **Tipo** (**01 Entrada a jornada**, **02 Salida hacia el comer**, **03 Entrada despues de almuerzo** o **04 Salida de jornada**), **Estado** y **Prioridad** (**Alta**, **Baja**, **Obligatoria** u **Opcional**). Ambas listas son catálogos propios de la asistencia.
3. En la tarjeta **¿Quién?** presione **Buscar colaborador** y elíjalo. La tarjeta muestra sus iniciales, su nombre y su código.
Al crear una asistencia, elija el colaborador con **Buscar colaborador** (solo llena la tarjeta), revise la fecha, la hora y el tipo, y luego presione **Guardar**.
Con **Limpiar** borra el colaborador elegido.
Mensajes de validación: "Establecer Fecha al Documento", "Establecer la hora de la asistencia", "Seleccione el tipo de marca" y "Seleccione el colaborador".
Modificar: selecciónela en la lista y presione **Editar**. Arriba tiene **Nuevo**, **Atras**, **Eliminar** y **Guardar**, y el estado actual del registro. Puede cambiar la fecha, la hora, el tipo y el colaborador; al editar nada se guarda solo: presione **Guardar** (en el teléfono, en la barra inferior).
Lista: columnas **Numero**, **Fecha** (fecha y hora de la marca, por ejemplo 2026-12-25 02:32 P.M), **Estado**, **Codigo** (código del colaborador), **Colaborador** y **Tipo** (el tipo de marca elegido, por ejemplo "01 Entrada a jornada"). Las asistencias manuales anteriores al campo Tipo lo muestran vacío.
Filtrar la lista: si su empresa tiene filtros configurados, arriba de la lista aparece el botón **Filtros**. Presiónelo, llene uno o varios campos (por ejemplo **Fecha**, **Colaborador** o **Tipo**) y presione **Filtrar**: busca en todas las asistencias, no solo en las que muestra la lista al entrar. Los filtros aplicados se ven junto al botón; toque uno para quitarlo o **Limpiar** para quitarlos todos. En el teléfono la ventana de filtros ocupa toda la pantalla.
Exportar a Excel: presione **Excel** (junto a **Filtros**). Descarga las columnas y los registros que muestra la lista en ese momento, incluidas todas sus páginas. Para exportar un día o un colaborador, primero aplique el filtro. Necesita conexión a internet.
Notas: no tiene **Imprimir**. Eliminar puede no estar permitido según el estado.
<!-- REVISAR: uso de Prioridad y efecto de cada Estado -->
Ver también: Asistencia del colaborador: huella y asistencia del reloj al editar; Ver las horas trabajadas de un colaborador (entradas, salidas y costo por hora); Registrar la asistencia de un cliente.

## Asistencia del colaborador: huella y asistencia del reloj al editar
Ruta: Menú > RRHH > ASIS. COL.
Reloj biométrico: si su empresa tiene un reloj conectado y aprobado en RELOJES BIOMETRICOS, cada marca del colaborador crea su asistencia sola en esta lista, con la fecha, la hora y el tipo de la marca; no hace falta registrarla a mano.
Editar una asistencia del reloj: se muestra el bloque **Registrada por reloj biométrico** con el **Tipo de marca** (Entrada, Salida, descanso u horas extra), la **Hora de la marca**, la **Fecha** y la serie del reloj. En **Fecha y hora** se muestra la hora original de la marca; si la modifica, se guarda la nueva.
Tipo al editar: el campo **Tipo** solo tiene **Entrada** y **Salida**. Las marcas de descanso o de horas extra se muestran como Entrada o Salida según corresponda, y al presionar **Guardar** quedan guardadas como Entrada o Salida.
Huella: en PC, al crear, se muestra el panel **Marque con su huella**; en el teléfono no aparece. Use **Buscar colaborador** para elegir al colaborador.
<!-- REVISAR: la lectura de huella tiene un fallo conocido sin corregir; no documentarla como operativa hasta confirmarla -->
Ver también: Registrar la asistencia de un colaborador; Asistencia creada por el reloj biométrico; Conectar un reloj biométrico.

## Ver el inicio de planilla: indicadores del mes (dashboard de asistencia)
Ruta: Menú > PLANILLA > **INICIO**. La pantalla se llama **INICIO · PLANILLA**.
Asistencia, puntualidad, horas extra y permisos de los colaboradores activos en un mes (no incluye a los que tienen estado INACTIVO). No muestra montos de dinero.
1. Al entrar se calcula el mes actual.
2. Para ver otro mes, en **Mes a consultar** elija el **Mes** (AAAA-MM, por ejemplo 2026-12).
3. Presione **Actualizar**.
Arriba se ve el periodo: mes, "Del ... al ...", en el mes actual "Asistencia calculada hasta" hoy, los **días laborables** transcurridos y los **colaboradores activos**.
Avisos:
- "La consulta se limitó por la cantidad de colaboradores...": máximo 300 colaboradores.
- "Los días posteriores a la fecha de corte no tienen datos de asistencia; solo se muestran sus permisos."
- "Hay ... permiso(s) pendiente(s) de aprobar en el mes.": permisos en estado REGISTRADO.
- "... colaborador(es) sin horario configurado": no se les calculan tardanzas, ausencias ni horas esperadas.
Mensajes: "Indique el mes a consultar." y "El mes debe tener el formato AAAA-MM, por ejemplo 2026-12.". Si falla la conexión, presione **Reintentar**.
Notas: usa el mismo cálculo que **HORAS** (marcas, horario, feriados y permisos aprobados), por eso las cifras coinciden. La ve el usuario cuyo rol tiene permiso sobre **INICIO**; el administrador siempre.
Ver también: Indicadores del inicio de planilla (tardanzas, salidas tempranas, horas extra y permisos); Gráficos y tablas del inicio de planilla (por día, top 10 de tardanzas y ausencias); Cómo se calculan los indicadores del inicio de planilla (promedio por día, % asistencia y % puntualidad).

## Indicadores del inicio de planilla (tardanzas, salidas tempranas, horas extra y permisos)
Ruta: Menú > PLANILLA > INICIO > **Actualizar**.
Tarjetas de indicadores del mes:
- **Colaboradores activos**.
- **Tardanzas promedio / día**: personas que llegan tarde por día laborable.
- **Salidas tempranas / día**: personas que salen temprano por día laborable.
- **Personas con horas extra**: cuántos colaboradores hicieron extra en el mes; debajo, las horas extra del mes y el promedio por día.
- **Permisos solicitados**: permisos registrados en el mes (por su fecha de registro); debajo, los días de permiso aprobados y los pendientes.
- **Días de vacaciones**.
- **Horas trabajadas promedio / día**: horas por persona presente; debajo, las horas esperadas por persona.
- **Ausencias**: días-persona sin marca ni permiso.
- **% Asistencia** y **% Puntualidad**.
- **Minutos tarde**: total del mes, en horas, y promedio de minutos por tardanza.
- **Horas faltantes**: horas esperadas no trabajadas.
Ver también: Ver el inicio de planilla: indicadores del mes (dashboard de asistencia); Cómo se calculan los indicadores del inicio de planilla (promedio por día, % asistencia y % puntualidad).

## Gráficos y tablas del inicio de planilla (por día, top 10 de tardanzas y ausencias)
Ruta: Menú > PLANILLA > INICIO > **Actualizar**.
Gráficos por día del mes:
- **Llegadas tarde y salidas tempranas por día**.
- **Horas extra por día**: personas con extra y total de horas extra.
- **Permisos por día**: personas con permiso aprobado, pendiente o de vacaciones, y las solicitudes registradas ese día.
- **Permisos por tipo**: dona con la cantidad de permisos de cada tipo ("Sin permisos en el mes." si no hay).
- **Horas trabajadas promedio por día**: trabajadas promedio contra esperadas promedio.
- **Presentes y ausentes por día**, con el % de asistencia.
Si no carga la librería de gráficos, se avisa y los datos se ven en la tabla por día.
Tablas:
- **Top 10 tardanzas**: colaboradores con más minutos tarde (**Veces** y **Minutos**).
- **Top 10 ausencias**: colaboradores con más ausencias.
- **Detalle por día**: presione **Ver detalle** para abrirla (**Ocultar** la cierra). Columnas: **Fecha**, **Día**, **Programados**, **Presentes**, **Ausentes**, **Incompletos**, **Tarde**, **Salida temprana**, **Con extra**, **H. extra**, **Solicitudes**, **Permiso aprob.**, **Permiso pend.**, **Vacaciones**, **H. trab. prom.**, **H. esp. prom.** y **% Asistencia**. Los días futuros se ven con "—". Los títulos quedan fijos al desplazarse.
- **Ver quiénes y por qué**: en **Detalle por día**, haga clic en el número de **Ausentes**, **Incompletos**, **Tarde** o **Salida temprana**. Se abre una ventana con cada colaborador, su **Turno**, sus **Marcas**, los **Minutos** (en tarde y salida temprana) y el **Motivo** (sin marcas, falta la salida, hora de entrada o salida contra el turno), con los permisos registrados de ese día, su estado y su nota.
Ver también: Indicadores del inicio de planilla (tardanzas, salidas tempranas, horas extra y permisos).

## Cómo se calculan los indicadores del inicio de planilla (promedio por día, % asistencia y % puntualidad)
Ruta: Menú > PLANILLA > INICIO.
- Día laborable: día con al menos un colaborador programado; no cuentan feriados ni días libres. En el mes actual solo se cuentan los días hasta hoy; los días futuros quedan vacíos, pero sus permisos sí se muestran.
- Promedio "por día" = total del mes ÷ días laborables transcurridos.
- Tarde: llegó después de la tolerancia del horario. Salida temprana: salió antes de la hora de salida. Una persona puede contar en ambos el mismo día.
- Horas extra: incluyen lo trabajado en días libres y feriados.
- Ausente: día laborable sin marcas y sin permiso que cubra la jornada. Un día **Incompleto** cuenta como presente.
- % Asistencia = presentes ÷ (programados − de permiso o vacaciones todo el día) × 100.
- % Puntualidad = (presentes − tardanzas) ÷ presentes × 100.
- Horas trabajadas promedio = horas trabajadas ÷ presentes, solo en días laborables.
- Permiso pendiente: estado REGISTRADO; aprobado: estado APLICADO. Solo el aprobado cubre horas.
Ejemplo: en 20 días laborables hubo 30 llegadas tarde: **Tardanzas promedio / día** = 1.5.
Ver también: Horas perdidas, llegadas tarde y tiempo adeudado: cómo se calculan; Aprobar o rechazar un permiso: cuándo cuenta en las horas; Horas extra, feriados y qué horario se usa en el reporte de horas.

## Ver las horas trabajadas de un colaborador (entradas, salidas y costo por hora)
Ruta: Menú > PLANILLA > **HORAS**. La pantalla se llama **HORAS TRABAJADAS**.
1. En la tarjeta **Consulta**, en **Buscar colaborador** (primera línea) escriba el nombre o el código.
2. Elija el **Colaborador** en la lista (si la búsqueda da uno solo, se elige solo).
3. Indique **Desde** y **Hasta** (traen del primer día del mes a hoy).
4. Presione **Consultar**.
Arriba se ven el colaborador, el rango y etiquetas: el origen del horario (**Horario propio**, **Departamento** y su nombre, o **General de la empresa**), los tramos por grupo de días (ej. "Lun–Vie 08:00 am - 12:00 pm / 02:00 pm - 06:00 pm"), las tolerancias de entrada y salida, el tope semanal de horas extra y el costo de la hora extra. Si en el rango hubo más de un horario, se ve un grupo de etiquetas por período (vea Varios horarios o costos en el mismo rango del reporte de horas).
Si aparece "El colaborador no tiene horario: configure el de su departamento o el general...", solo se calculan las horas trabajadas.
Restricciones: el rango máximo es de 93 días. Solo aparecen colaboradores activos.
Mensajes: "Seleccione el colaborador.", "Indique las fechas Desde y Hasta.", "La fecha Desde no puede ser posterior a la fecha Hasta.", "El rango máximo es de 93 días." y "No se encontró información del colaborador para el rango seleccionado.". Si falla la conexión, presione **Reintentar**.
Esta es la pestaña **Por colaborador**; para ver a todos elija **★ Todos los colaboradores**.
Ver también: Totales y gráfico del reporte de horas; Varios horarios o costos en el mismo rango del reporte de horas; Configurar el horario de trabajo por departamento (CONFIGURACION DE HORARIOS).

## Varios horarios o costos en el mismo rango del reporte de horas
Ruta: Menú > PLANILLA > **HORAS** > **Consultar**.
Cada día se calcula con el horario, el departamento de la empresa y el costo por hora que regían ese día. Si algo cambió dentro del rango, la pantalla lo muestra así:
- Arriba, un grupo de etiquetas por período ("Del ... al ...") con su horario, y el aviso "En este rango rigen ... horarios; cada día se calcula con el suyo.". Un período sin horario dice **Sin horario**.
- En **Detalle por día**, el día del cambio lleva el rótulo **Nuevo horario** (o **Sin horario**) junto a la fecha.
- **Costo por hora** dice **Varios costos** y debajo cada período con su costo ("Del ... al ...: 50.00"). Los montos suman lo de cada día con el costo que regía esa fecha.
- **Costo hora extra** dice **Varios costos** si se pagaron horas extra con costos distintos.
En la pestaña **Todos los colaboradores**:
- Junto al código del colaborador se ve "2 horarios" (o la cantidad que corresponda).
- **Costo/h** dice **Varios costos** con sus períodos.
En Excel: el detalle trae las columnas **Cambio de horario** y **Costo/h** de cada día.
Notas:
- No es un cierre de planilla: si corrige o elimina un horario pasado, o pone un costo o departamento con fecha pasada, el reporte de esos días cambia. Guarde el Excel si necesita conservar lo calculado.
- Los permisos ya guardados (sus **Días**) y el saldo de vacaciones no se recalculan.
Ver también: Cambiar el horario desde una fecha (Vigente desde); Cambiar el departamento o el costo por hora de un colaborador desde una fecha; Exportar a Excel las horas trabajadas.

## Totales y gráfico del reporte de horas
Ruta: Menú > PLANILLA > HORAS > **Consultar**.
Indicadores de arriba: **Horas trabajadas**, **Horas esperadas**, **Horas no trabajadas**, **Minutos tarde**, **Costo por hora**, **Horas extra pagables** (con las horas sobre el tope, si hay), **Monto horas extra** y **Monto adeudado**.
Gráfico **Horas por día**: barras de horas trabajadas contra horas esperadas de cada día y una línea con los minutos tarde. Si no carga, el detalle se ve en las tablas.
Tabla **Detalle por día**: **Fecha**, **Día**, **Turno**, **Entrada**, **Salida**, **Marcas**, **H. trabajadas**, **H. esperadas**, **Min. tarde**, **Min. salida anticipada**, **H. perdidas**, **Monto adeudado**, **H. permiso c/goce**, **H. permiso s/goce**, **Min. fuera**, **Min. compensados**, **H. extra** (brutas), **H. extra pagables**, **Sobre tope**, **Monto extra** y **Estado**.
Las horas de **Turno**, **Entrada** y **Salida** llevan la etiqueta **A.M.** (amarilla) o **P.M.** (azul); también en el detalle por día de **Todos los colaboradores**.
- **Turno**: los tramos del horario de ese día (ej. "08:00 am - 12:00 pm" y "02:00 pm - 06:00 pm"); con varios tramos cada línea indica su tardanza o salida temprana ("02:00 pm - 06:00 pm · tarde 5 min"). Si pasa la medianoche dice **Turno nocturno**.
- **Marcas**: el botón **Ver marcas (N)**, donde N es la cantidad de marcas del día, abre una ventana con una fila por marca: **No.**, **Fecha**, **Hora** y **Tipo**. Si no hay marcas se ve "—".
- **H. permiso c/goce** y **H. permiso s/goce**: horas del horario cubiertas por un permiso aprobado, con pago o sin pago.
- **Min. fuera**: minutos de salidas temporales sin permiso que pasan del tiempo de almuerzo.
- **Min. compensados**: minutos repuestos en la misma jornada (solo si su empresa compensa el tiempo).
- En día libre o feriado, **H. trabajadas** queda en 0 con el rótulo "Se paga como extra".
Ver también: Estado del día en el reporte de horas (Completo, Tarde, Salida temprana, Permiso, Vacaciones); Resumen del reporte de horas y total a pagar; Turno nocturno y horario quebrado en el reporte de horas.

## Estado del día en el reporte de horas (Completo, Tarde, Salida temprana, Permiso, Vacaciones)
Ruta: Menú > PLANILLA > HORAS > tabla **Detalle por día**, columna **Estado**.
- **Completo**: tiene entrada y salida, y llegó y salió a tiempo (dentro de la tolerancia) en cada tramo.
- **Tarde**: entró después de la tolerancia en algún tramo. Si además salió temprano, se muestra Tarde.
- **Salida temprana**: llegó a tiempo, pero salió antes de la hora de salida de un tramo (pasando la tolerancia) sin un permiso aprobado que lo cubra.
- **Permiso**: toda la jornada está cubierta por un permiso aprobado.
- **Vacaciones**: toda la jornada está cubierta por un permiso de vacaciones aprobado.
- **Incompleto**: falta la entrada o la salida; en horario quebrado, también cuando un tramo quedó sin marcas y sin permiso.
- **Ausente**: día laborable sin marcas.
- **Libre**: día sin tramos. Si trabajó, todo se paga como hora extra.
- **Feriado**: se ve en lila con el nombre del feriado; no es ausencia ni deuda. Lo trabajado se paga como hora extra.
- **Futuro**: fecha posterior a hoy; no se cuenta.
- **Sin horario**: no hay horario para ese día.
Junto al estado se muestra el nombre del permiso aprobado de ese día, aunque cubra solo unas horas (por ejemplo "Completo - Permiso justificado").
Notas: un turno que pasa la medianoche toma el estado del día en que inicia. Un permiso solo solicitado (estado REGISTRADO) no cambia el estado del día.
Ver también: Aprobar o rechazar un permiso: cuándo cuenta en las horas; Turno nocturno y horario quebrado en el reporte de horas.

## Resumen del reporte de horas y total a pagar
Ruta: Menú > PLANILLA > HORAS > **Consultar** > tabla **Resumen**.
- Días: laborables, trabajados, ausencias, incompletos, con tardanza, **Días feriados**, **Días con salida temprana**, **Días de permiso** y **Días de vacaciones**.
- **Minutos fuera sin permiso** (salidas temporales que pasan del almuerzo) y **Minutos compensados** (tardanza, almuerzo largo o salida temprana repuestos el mismo día).
- Horas esperadas, trabajadas y no trabajadas; minutos tarde y de salida anticipada; **Costo por hora**, **Monto adeudado** y **Monto devengado por horas trabajadas**.
- **Horas extra registradas**, **Horas extra sobre el tope** (no se pagan), **Horas extra pagables**, **Costo hora extra** y **Monto horas extra** (pagables × costo).
- **Horas de permiso con goce** y **Monto permiso con goce** (horas × costo por hora); **Horas de permiso sin goce** y **Monto permiso sin goce** (no se paga y tampoco es monto adeudado).
- **Total a pagar** = monto devengado por horas trabajadas + monto permiso con goce + monto horas extra. Debajo se ve la suma con los valores.
Notas: el Total a pagar es una referencia para preparar la planilla; P. PLANILLA no lo toma sola.
Ver también: Totales y gráfico del reporte de horas; Permiso con goce, sin goce y vacaciones (saldo de vacaciones).

## Ver las horas de todos los colaboradores a la vez
Ruta: Menú > PLANILLA > **HORAS** > pestaña **Todos los colaboradores**.
Calcula las horas de todos los colaboradores activos con el mismo cálculo de la pestaña **Por colaborador** (horario, tolerancias, feriados y costo por hora de cada uno, según el día).
1. Abra la pestaña, o en **Colaborador** elija **★ Todos los colaboradores**.
2. Indique **Desde** y **Hasta**.
3. Presione **Consultar**.
Tarjetas de totales: **Horas trabajadas**, **Horas esperadas**, **Horas perdidas**, **Cumplimiento** (%), **Horas extra pagables**, **Monto devengado**, **Monto horas extra** y **Monto adeudado**.
**Ordenar por**: **Nombre**, **Monto adeudado (mayor primero)**, **Horas perdidas (mayor primero)**, **Horas trabajadas (mayor primero)** o **Cumplimiento (menor primero)**.
Tabla **Resumen por colaborador**: **Colaborador**, **Costo/h**, **Días lab.**, **Días trab.**, **Ausencias**, **H. esperadas**, **H. trabajadas**, **H. perdidas**, **Min. tarde**, **H. extra pag.**, **Cumplimiento** (barra verde desde 95 %, amarilla desde 80 %, roja si es menor), **Devengado**, **Monto extra**, **Adeudado**, **Permiso c/goce**, **Total a pagar** (devengado + permiso c/goce + extra) y una fila **TOTAL**. El botón **Ver días** abre la tabla de detalle por día de ese colaborador (**Ocultar** la cierra).
Restricciones: el rango máximo es de 93 días y se calculan hasta 300 colaboradores; si hay más, se avisa "Se muestran solo los primeros ... colaboradores.".
Notas: los colaboradores sin horario aparecen con horas esperadas y perdidas en cero, y la pantalla avisa cuántos son.
Ver también: Estadística en tiempo y dinero de todos los colaboradores; Ver las horas trabajadas de un colaborador (entradas, salidas y costo por hora).

## Estadística en tiempo y dinero de todos los colaboradores
Ruta: Menú > PLANILLA > HORAS > pestaña **Todos los colaboradores** > **Consultar**.
Debajo de la tabla **Resumen por colaborador** está la tarjeta **Estadística en tiempo y dinero**:
- **Distribución del tiempo**: dona con las horas trabajadas en horario, las horas perdidas y las horas extra pagables; al centro, el % de cumplimiento.
- **Distribución del dinero**: dona con el monto devengado, el adeudado y el de horas extra; al centro, el monto adeudado.
- **Tiempo por colaborador (horas)**: barras horizontales de horas trabajadas, perdidas y extra de cada colaborador.
- **Dinero por colaborador (horas × costo por hora)**: barras horizontales de devengado, extra y adeudado de cada colaborador.
Cálculos:
- Cumplimiento = horas trabajadas dentro del horario / horas esperadas.
- Devengado = horas trabajadas × costo por hora del colaborador.
- Adeudado = horas perdidas × costo por hora.
- Monto extra = horas extra pagables × costo de la hora extra.
- Total a pagar (columna de **Resumen por colaborador**) = devengado + permiso con goce + monto extra.
Notas: las barras siguen el orden elegido en **Ordenar por**.
Ver también: Ver las horas de todos los colaboradores a la vez; Horas perdidas, llegadas tarde y tiempo adeudado: cómo se calculan.

## Exportar a Excel las horas trabajadas
Ruta: Menú > PLANILLA > HORAS > **Consultar**.
Pestaña **Por colaborador**:
- Botón **Excel** en la tarjeta **Detalle por día**: descarga el detalle de cada día, con las marcas.
- Botón **Excel** en la tarjeta **Resumen**: descarga el resumen (concepto y valor).
Pestaña **Todos los colaboradores**:
- Botón **Excel (resumen y días)** en **Resumen por colaborador**: descarga un archivo con dos hojas: **Resumen** (con la fila TOTAL, en el orden elegido en **Ordenar por**) y **Detalle por día** de todos los colaboradores (con el código y el nombre en cada fila).
- Al abrir **Ver días** de un colaborador, su detalle tiene el botón **Excel** y el botón **Cerrar**.
Columnas del detalle: **Turno** (los tramos del día, ej. "08:00 am - 12:00 pm / 02:00 pm - 06:00 pm") y **Termina día siguiente** (Sí o No). **Marcas** muestra una línea por cada par entrada → salida; las del día siguiente llevan "(+1)". **Cambio de horario** dice "Nuevo horario" en el día en que empieza otro horario y **Costo/h** trae el costo por hora que regía ese día.
Permisos: el detalle incluye **H. permiso c/goce**, **H. permiso s/goce**, **Min. fuera**, **Min. compensados** y el nombre del permiso en el estado; el resumen incluye los días, horas y montos de permiso y el **Total a pagar**; **Excel (resumen y días)** incluye **Permiso c/goce** y **Total a pagar**.
Notas:
- Los números se exportan sin formato, para poder sumarlos en Excel.
- La primera vez se necesita internet para cargar el generador de Excel; si falla se muestra "No se pudo generar el Excel. Verifique su conexión a internet e intente de nuevo.".
Ver también: Ver las horas trabajadas de un colaborador (entradas, salidas y costo por hora); Ver las horas de todos los colaboradores a la vez.

## Horas perdidas, llegadas tarde y tiempo adeudado: cómo se calculan
Ruta: Menú > PLANILLA > HORAS.
- Entrada y salida del día: la primera marca de **Entrada** y la última de **Salida** posterior a ella. Las marcas de descanso del reloj no se toman en cuenta. Si ninguna marca del día tiene tipo, se usan la primera y la última.
- Una sola marca o sin pareja: **Incompleto** (0 h trabajadas; las esperadas se pierden).
- Día laborable sin marcas (hasta hoy): **Ausente**; todas sus horas se pierden.
- Horas esperadas = suma de los tramos del día; con un solo tramo, su duración menos el almuerzo del día.
- Se toman todas las asistencias del colaborador que no estén eliminadas, sin importar su Estado.
- Horas trabajadas: solo lo trabajado dentro de los tramos, menos el almuerzo y las salidas temporales, sin pasar de las esperadas. El tiempo entre tramos no se paga ni es extra.
- Tolerancia: se aplica en cada tramo. Llegar o salir dentro de ella es puntual; si la pasa, se cuenta completa desde la hora del tramo (minuto 0). La tardanza no incluye el almuerzo. Con horario propio la tolerancia es solo de entrada.
- Permisos aprobados: lo que cubren no es tardanza, salida temprana ni hora perdida.
- Horas perdidas = esperadas − trabajadas − horas de permiso.
- Monto adeudado = horas no trabajadas × **Costo/H** del colaborador.
Ejemplo: tramo de 08:00 am a 05:00 pm con 60 min de almuerzo y 10 de tolerancia = 8 h esperadas. Si entra a las 08:20 am y sale a las 05:00 pm, tiene 20 min tarde y pierde 0.33 h.
Ver también: Almuerzo y salidas temporales en el reporte de horas (minutos fuera); Turno nocturno y horario quebrado en el reporte de horas.

## Almuerzo y salidas temporales en el reporte de horas (minutos fuera)
Ruta: Menú > PLANILLA > HORAS.
Día de un solo tramo con **Almuerzo (min)**:
- El almuerzo se ubica a la mitad del tramo. Ejemplo: de 08:00 am a 05:00 pm con 60 min, el almuerzo va de 12:00 pm a 01:00 pm.
- Si el colaborador sale antes de esa franja (por ejemplo, trabaja de 08:00 am a 11:30 am), no se le descuenta almuerzo.
- Si no marca el almuerzo, se descuenta el tiempo de almuerzo completo.
- Si marca su salida y su regreso de almuerzo (aunque sea a otra hora) y se pasa del tiempo de almuerzo, el exceso se descuenta como horas perdidas.
- Si regresa antes, esos minutos no son hora extra; solo sirven para reponer tiempo si su empresa compensa el tiempo.
Día con varios tramos (horario quebrado): no hay almuerzo. El tiempo entre tramos es la pausa: no se paga, no es esperado y no es extra.
Salidas temporales: cada salida y regreso durante la jornada es una pausa y no se paga. Lo que pase del tiempo de almuerzo y no esté cubierto por un permiso aprobado se muestra en **Min. fuera** y en **Minutos fuera sin permiso** del resumen. Una salida sin regreso no se toma en cuenta.
Ver también: Horas perdidas, llegadas tarde y tiempo adeudado: cómo se calculan; Configurar un horario quebrado (mañana y tarde); Compensar la llegada tarde, el almuerzo largo o la salida temprana el mismo día.

## Compensar la llegada tarde, el almuerzo largo o la salida temprana el mismo día
Ruta: Menú > PLANILLA > HORAS.
Según la configuración de su empresa, el tiempo que le falta a un colaborador en una jornada se puede reponer en esa misma jornada. Si su empresa no lo tiene activo, no se compensa: lo que falta es hora perdida y lo trabajado de más es hora extra.
Qué se repone: la llegada tarde, el exceso de almuerzo y la salida temprana que no cubre un permiso aprobado.
Con qué se repone, en este orden:
1. El almuerzo no tomado: solo si marcó su salida y su regreso de almuerzo y regresó antes. Si no marcó el almuerzo, se toma como completo y no repone nada. En horario quebrado, el tiempo entre tramos solo repone si marcó una pausa en ese tiempo.
2. El tiempo trabajado después de la hora de salida.
3. El tiempo trabajado antes de la hora de entrada.
Resultado:
- Los minutos repuestos se ven en **Min. compensados** y dejan de ser horas perdidas y monto adeudado.
- Ese tiempo ya no es hora extra; la tolerancia de horas extra se aplica a lo que sobra.
- La llegada tarde y la salida temprana se siguen mostrando (**Min. tarde**, estado **Tarde** o **Salida temprana**).
Ejemplo: horario de 08:00 am a 05:00 pm. Llega a las 08:30 am y sale a las 05:45 pm: los 30 min tarde se reponen con 30 de los 45 min después de la salida; quedan 15 min de extra si pasan la tolerancia de salida.
Restricciones: solo compensa dentro de la misma jornada (en un turno nocturno, la que inicia ese día); el tiempo de una jornada no repone el de otra.
Ver también: Almuerzo y salidas temporales en el reporte de horas (minutos fuera); Parámetros de la empresa: Horas de los colaboradores.

## Horas extra, feriados y qué horario se usa en el reporte de horas
Ruta: Menú > PLANILLA > HORAS.
Qué horario se usa cada día: el que regía ese día. Con **Horario propio**, el suyo. Si no, el del departamento que tenía el colaborador en esa fecha; si ese departamento no tiene (o no tiene departamento), el GENERAL; si tampoco hay, su horario propio si lo tiene; si no, **Sin horario**. Cada día usa los horarios y feriados de su año.
- Horas extra: lo trabajado antes del inicio o después del fin de los tramos (si no pasa de la tolerancia no cuenta; si la pasa, cuenta completo). El tiempo entre tramos no es extra.
- Con horario propio: sin tolerancia de salida, sin tope y al costo por hora (factor 1).
- Día libre o feriado: no hay horas esperadas ni deuda; lo trabajado se paga solo como extra (rótulo "Se paga como extra").
- Feriado nacional o local del **Departamento del pais** del colaborador (no el de la empresa): estado **Feriado**, en lila con su nombre; si hay uno nacional y uno local, se muestra el local.
- Tope semanal: la semana va de lunes a domingo y las extras se acumulan en orden de fechas, contando desde el lunes aunque el reporte empiece otro día. Lo que pasa de **Máx. horas extra por semana** se muestra en **Sobre tope** y no se paga.
- Costo de la hora extra: el **Costo hora extra** del horario; si es 0, el costo/hora del colaborador en esa fecha × **Factor hora extra**.
Ejemplo: tope de 6 h por semana; si el lunes hace 4 h extra y el martes 3 h, el martes se pagan 2 h y 1 h queda sobre el tope.
Ver también: Varios horarios o costos en el mismo rango del reporte de horas; Horas extra de un horario (tope semanal, costo y factor); Turno nocturno y horario quebrado en el reporte de horas; Registrar los feriados del año (calendario de feriados).

## Turno nocturno y horario quebrado en el reporte de horas
Ruta: Menú > PLANILLA > HORAS.
Turno que pasa la medianoche (ej. 09:00 pm a 03:00 am):
- Cuenta en el día en que inicia: ese día define la fila del reporte, si es feriado o día libre, y la semana del tope de horas extra.
- Las marcas de la madrugada siguiente se asignan a ese turno y se muestran con "(+1)" (ej. "03:05 am SALIDA (+1)").
- La columna **Turno** muestra "09:00 pm → 03:00 am (+1)" y el rótulo **Turno nocturno**.
- Un permiso de día completo cubre la jornada que inicia ese día.
- Las marcas se toman hasta unas horas después del fin del turno (4 horas, según la configuración de su empresa).
Horario quebrado (varios tramos, ej. 08:00 am - 12:00 pm y 02:00 pm - 06:00 pm):
- Las horas esperadas son la suma de los tramos; el tiempo entre tramos no se paga ni es extra.
- La tardanza y la salida temprana se cuentan en cada tramo, con la tolerancia.
- Un tramo sin marcas y sin permiso deja el día **Incompleto** y sus horas como perdidas.
- En **Turno**, cada tramo dice su tardanza o salida temprana ("02:00 pm - 06:00 pm · tarde 5 min").
Ejemplo: tramos 08:00 am - 12:00 pm y 02:00 pm - 06:00 pm, tolerancia 10 min. Marca 07:58 am, 12:01 pm, 02:05 pm y 06:02 pm: 8 h trabajadas, sin tardanza. Si regresa a las 02:20 pm, tiene 20 min tarde en el segundo tramo.
Ver también: Configurar un turno nocturno que pasa la medianoche; Configurar un horario quebrado (mañana y tarde); Parámetros de la empresa: Horas de los colaboradores.

## Conectar un reloj biométrico
Ruta: Menú > **RELOJES BIOMETRICOS** (junto a ASIS. COL). La pantalla se llama **RELOJES BIOMÉTRICOS**.
Los relojes de marcación ZKTeco y compatibles con ADMS (iclock push) se conectan solos a posMe por internet y envían las marcas de los colaboradores.
Antes de empezar: pida al equipo de soporte de posMe que active los relojes biométricos en su empresa y le dé la dirección del servidor (un subdominio dedicado a su instalación de posMe).
1. En el reloj entre al menú **Comunicación** > **ADMS** (en algunos modelos, **Servidor en la nube**).
2. En la dirección del servidor escriba el dominio que le dio soporte.
3. Puerto: **80** (o **443** si el firmware del reloj permite HTTPS). Deje el proxy desactivado y guarde.
4. Espere unos segundos. En posMe abra RELOJES BIOMETRICOS, pestaña **Dispositivos**, y presione **Refrescar**. El reloj aparece con el estado **Pendiente**.
5. Presione **Aprobar**, escriba el **Nombre** (por ejemplo, Reloj entrada principal), elija la **Sucursal**, deje marcado **Autorizado** y presione **Guardar**.
Importante: mientras el reloj esté **Pendiente** no se procesa ninguna de sus marcas ni se le pueden enviar empleados.
Si la lista dice "Aún no se ha conectado ningún reloj...", el reloj todavía no ha llegado a posMe.
Notas: según la configuración de su empresa, los relojes nuevos pueden no registrarse solos; en ese caso consulte a soporte.
<!-- REVISAR: menú padre de RELOJES BIOMETRICOS (va junto a ASIS. COL); menú del reloj varía por modelo -->
Ver también: Aprobar, editar o dar de baja un reloj biométrico; Enviar empleados a un reloj biométrico; Problemas con el reloj biométrico: el reloj no aparece o no llegan las marcas.

## Aprobar, editar o dar de baja un reloj biométrico
Ruta: Menú > RELOJES BIOMETRICOS > pestaña **Dispositivos**.
Cada reloj se muestra en una tarjeta con: **Reloj** (nombre, serie, modelo, IP y firmware), **Sucursal**, **Estado**, **Última actividad**, **Usuarios / Huellas**, **Comandos** (pendientes y con error) y **Última marca**.
Horas: las fechas de las pestañas **Dispositivos**, **Cola de comandos** y **Últimas marcas** se muestran en formato de 12 horas, con la etiqueta **A.M.** (amarilla) o **P.M.** (azul). Al pasar el mouse sobre la etiqueta dice "A.M. Mañana" o "P.M. Tarde".
Estado: **Autorizado** o **Pendiente**, y **En línea** (el reloj se comunicó en los últimos 3 minutos) o **Desconectado**.
Aprobar: en un reloj Pendiente presione **Aprobar**; la casilla **Autorizado** ya viene marcada. Escriba **Nombre**, elija **Sucursal** y presione **Guardar**.
Editar: en un reloj autorizado presione **Editar**, cambie el **Nombre** o la **Sucursal** y presione **Guardar**. Si desmarca **Autorizado**, el reloj vuelve a Pendiente y sus marcas dejan de procesarse.
Dar de baja:
1. Presione **Editar**, desmarque **Activo** y presione **Guardar**.
2. Se muestra **Confirmar baja del reloj**: el reloj dejará de aparecer en la lista y sus comandos pendientes no se enviarán.
3. Presione **Sí, dar de baja** (o **Volver** para no hacerlo).
Mensajes de validación: "Escriba el nombre del reloj." y "Seleccione la sucursal.".
Ver también: Conectar un reloj biométrico; Enviar empleados a un reloj biométrico.

## Enviar empleados a un reloj biométrico
Ruta: Menú > RELOJES BIOMETRICOS > pestaña **Dispositivos** > botón **Enviar empleados** del reloj.
Solo se envían a relojes autorizados; si el reloj está Pendiente el botón está desactivado ("Primero apruebe el reloj").
1. En **¿Qué empleados desea enviar?** elija **Todos los empleados** o **Seleccionados**.
2. Si eligió Seleccionados, escriba nombre, código o PIN y presione **Buscar**. Marque las casillas de los colaboradores; use **Marcar visibles** para marcar todos los de la búsqueda y **Quitar todos** para limpiar la selección.
3. Marque **Incluir huellas** si quiere enviar también las huellas ya guardadas en posMe (viene desmarcada).
4. La casilla **Limpiar los usuarios del reloj antes de enviar** viene desmarcada: así solo se agregan o actualizan empleados. Si la marca, borra del reloj todos los usuarios, huellas, contraseñas y marcas guardadas en el equipo, y deja solo los empleados de este envío. Las marcas ya recibidas en posMe se conservan. Las huellas que no estén en posMe y las contraseñas de los colaboradores **Normal** se deben registrar de nuevo. El reloj debe estar **En línea**.
5. Presione **Enviar**.
Resultado: "Los comandos quedaron en cola. El reloj los tomará en su próxima conexión.", con **Comandos en cola**, **Empleados enviados** y **Omitidos** (tabla con el **Motivo**, por ejemplo "PIN invalido" o "Empleado inactivo o inexistente"). El reloj los recibe en segundos.
PIN: el código del colaborador en el reloj es su número interno en posMe, que se muestra como **PIN** en la lista. Con ese PIN marca el colaborador y con él posMe sabe quién marcó.
Rol y contraseña: cada colaborador se crea o actualiza en el reloj con el **Rol dentro del reloj** de su ficha. El **PIN o contraseña del reloj** solo se envía a los colaboradores con **Rol Administrador**; a los de **Rol Normal** no se les envía contraseña, para que el administrador se la registre en el reloj junto con sus huellas. La lista muestra **Rol Normal** o **Rol Administrador**.
Mensaje de validación: "Marque al menos un empleado para enviar.".
Ver también: Asignar la contraseña y el rol del colaborador en el reloj biométrico; Huellas de los colaboradores en los relojes biométricos; Ver la cola de comandos de un reloj biométrico.

## Asignar la contraseña y el rol del colaborador en el reloj biométrico
Ruta: Menú > RRHH > COLABORADORES > **Nuevo** o **Editar** > tarjeta **Reloj biométrico**.
1. En **PIN o contraseña del reloj** escriba solo números, máximo 8 dígitos. Solo se envía al reloj si el rol es **Administrador**; para un colaborador **Normal** puede dejarlo vacío.
2. En **Rol dentro del reloj** elija **Normal** (el que viene por defecto) o **Administrador**. Por lo general debe ser **Normal**; **Administrador** puede entrar al menú del reloj.
3. Presione **Guardar**.
4. Envíe el colaborador al reloj desde RELOJES BIOMETRICOS con **Enviar empleados** (todos o seleccionados). El colaborador queda en el reloj con ese rol; si es **Administrador**, también con esa contraseña.
Mensaje de validación: "La contraseña del reloj debe tener solo numeros (maximo 8 digitos)" si escribe letras u otros signos, o más de 8 dígitos.
Notas:
- El ID de usuario (PIN) del colaborador en el reloj sigue siendo su número interno en posMe; la contraseña es aparte.
- Si cambia el rol o la contraseña, vuelva a enviar el colaborador al reloj para que el cambio llegue al equipo.
- Envíe primero al menos un colaborador **Administrador** con su contraseña: con él se entra al menú del reloj para registrar la contraseña y las huellas de los demás colaboradores directamente en el equipo.
- A los colaboradores **Normal** posMe no les envía contraseña, así que al volver a enviarlos sin limpiar los usuarios del reloj no se borra la que el administrador les registró en el reloj. Esa contraseña queda solo en el reloj, no en la ficha de posMe.
- Cuando una huella se copia sola a otros relojes, el colaborador también se crea allí con su rol (y su contraseña solo si es **Administrador**).
Ver también: Enviar empleados a un reloj biométrico; Huellas de los colaboradores en los relojes biométricos; Modificar o eliminar un colaborador.

## Huellas de los colaboradores en los relojes biométricos
Ruta: Menú > RELOJES BIOMETRICOS.
Cuando un colaborador registra su huella en un reloj autorizado, posMe la guarda y la copia sola a los demás relojes autorizados de la empresa que usen la misma versión de huella (algoritmo). Así el colaborador registra su huella una sola vez.
Para que funcione:
1. Envíe primero el colaborador al reloj desde posMe con **Enviar empleados**, para que el reloj tenga su PIN de posMe.
2. Registre la huella en el reloj sobre ese mismo usuario (mismo PIN).
Si la huella se registra con un PIN que no es de un colaborador activo de posMe, se ignora y no se copia.
En el dato **Usuarios / Huellas** de la pestaña Dispositivos ve cuántos usuarios y huellas tiene cada reloj. Al enviar empleados con **Incluir huellas** solo se envían las huellas compatibles con la versión de ese reloj.
Notas: la copia automática de huellas depende de la configuración de su empresa.
Ver también: Enviar empleados a un reloj biométrico.

## Ver la cola de comandos de un reloj biométrico
Ruta: Menú > RELOJES BIOMETRICOS > pestaña **Cola de comandos**.
Los comandos son las órdenes que posMe deja para el reloj (por ejemplo, enviar un empleado o una huella). El reloj las toma cuando se comunica.
1. Elija el **Dispositivo** (o Todos) y el **Estado**: **Pendiente**, **Enviado**, **Ejecutado** o **Error**.
2. Presione **Refrescar**. Se muestran hasta 100 comandos, los más recientes primero, con **Reloj**, **Comando**, **Estado**, **Creado**, **Enviado** y **Resultado**.
3. En un comando con **Error** se muestra el mensaje del reloj. Presione **Reintentar** para volver a ponerlo en cola; aparece "El comando volvió a la cola.".
4. En los comandos de un colaborador **Administrador** aparece la etiqueta **Administrador** con su **PIN** y su **Contraseña**, tal como se enviaron al reloj. Para entrar al menú del reloj escriba ese PIN como ID de usuario y luego esa contraseña. Si dice "sin contraseña", asígnela en la ficha del colaborador y vuelva a enviarlo.
Notas: Pendiente = aún no lo toma el reloj; Enviado = el reloj lo recibió; Ejecutado = el reloj confirmó que lo aplicó.
Ver también: Problemas con el reloj biométrico: marca Sin empleado, todo llega como Entrada o comando en Error.

## Ver las marcas del reloj biométrico (Últimas marcas)
Ruta: Menú > RELOJES BIOMETRICOS > pestaña **Últimas marcas**.
1. Elija el **Dispositivo** (o Todos) e indique **Desde** y **Hasta** (obligatorios).
2. Presione **Refrescar**. Se muestran hasta 200 marcas, las más recientes primero.
Columnas: **Fecha y hora**, **Empleado** (nombre, PIN y código), **Reloj**, **Tipo**, **Procesamiento** y **Asistencia**.
Tipo: **Entrada**, **Salida**, **Salida a descanso**, **Regreso de descanso**, **Entrada horas extra** o **Salida horas extra**, más la forma de verificación: **Huella**, **Rostro**, **Tarjeta** o **Contraseña**.
Procesamiento:
- **Procesada**: creó la asistencia.
- **Duplicada**: la misma persona volvió a marcar el mismo tipo (por ejemplo, dos entradas) dentro de pocos segundos (60 por defecto); no crea otra asistencia. Una entrada seguida de su salida no es duplicada.
- **Sin empleado**: el PIN no corresponde a un colaborador activo.
- **Error**: no se pudo crear la asistencia; se muestra el motivo (por ejemplo, ciclo contable cerrado).
- **Pendiente**: aún no se procesa.
En **Asistencia**, el número abre la asistencia creada.
Mensajes: "Indique las fechas Desde y Hasta." y "La fecha Desde no puede ser posterior a la fecha Hasta.".
Ver también: Asistencia creada por el reloj biométrico.

## Asistencia creada por el reloj biométrico
Ruta: Menú > RRHH > ASIS. COL.
Cada marca procesada de un reloj autorizado crea sola un registro de asistencia del colaborador, con la fecha y hora de la marca. No hay que registrarla a mano.
En las referencias de esa asistencia queda: IACLOCK (origen), el tipo de marca (Entrada, Salida...), la serie del reloj y el número de la marca.
En la columna **Tipo** de la lista se ve **Entrada** o **Salida**; las marcas de descanso y de horas extra también se ven como Entrada o Salida. En PLANILLA > **HORAS** las marcas de descanso no se toman en cuenta.
Si el reloj vuelve a enviar marcas que ya llegaron, no se duplican.
Desde RELOJES BIOMETRICOS > **Últimas marcas**, el número de la columna **Asistencia** abre ese registro.
Notas: según la configuración de su empresa, las marcas pueden guardarse sin crear asistencia.
Ver también: Registrar la asistencia de un colaborador; Asistencia del colaborador: huella y asistencia del reloj al editar; Ver las marcas del reloj biométrico (Últimas marcas).

## Problemas con el reloj biométrico: el reloj no aparece o no llegan las marcas
Ruta: Menú > RELOJES BIOMETRICOS.
El reloj no aparece en Dispositivos:
- Revise en el reloj la dirección del servidor (el dominio que le dio soporte), el puerto 80 (o 443) y que el proxy esté desactivado.
- Revise que el reloj tenga internet (cable o Wi-Fi) y presione **Refrescar**.
- Pida a soporte confirmar que los relojes biométricos están activos en su empresa y que el servidor recibe las conexiones del reloj.
- Si su empresa no registra relojes nuevos solos, soporte debe darlo de alta.
El reloj aparece pero no llegan las marcas:
- Si dice **Pendiente**, falta aprobarlo: presione **Aprobar** y **Guardar**. Las marcas no se procesan hasta aprobarlo.
- Si dice **Desconectado**, el reloj no se comunica desde hace más de 3 minutos: revise su internet.
- Revise en **Últimas marcas** el rango de fechas y el estado de cada marca.
Ver también: Conectar un reloj biométrico; Aprobar, editar o dar de baja un reloj biométrico.

## Problemas con el reloj biométrico: marca Sin empleado, todo llega como Entrada o comando en Error
Ruta: Menú > RELOJES BIOMETRICOS.
- Marca **Sin empleado**: el PIN con que marcó la persona no es el de un colaborador activo de posMe. Envíe el colaborador desde posMe con **Enviar empleados** (su PIN es su número en posMe) y que marque con ese usuario.
- Todas las marcas llegan como **Entrada**: muchos relojes envían Entrada si el colaborador no presiona la tecla de Entrada o Salida antes de marcar. Indíquele presionarla o configure las teclas en el reloj. Mientras tanto, en PLANILLA > **HORAS** esos días quedan **Incompleto** (no hay salida); corrija el **Tipo** de la marca de salida en ASIS. COL con **Editar**.
- Marca en **Error**: lea el mensaje en Procesamiento. Si es por ciclo contable cerrado, abra el ciclo o consulte a su contador.
- Comando en **Error** en la Cola de comandos: lea el mensaje y el código del reloj, corrija la causa y presione **Reintentar**.
- Marca **Duplicada**: la persona marcó dos veces seguidas el mismo tipo (por ejemplo, dos entradas); es normal y no crea otra asistencia.
Ver también: Ver la cola de comandos de un reloj biométrico; Ver las marcas del reloj biométrico (Últimas marcas).

## Ver la ubicación de los colaboradores en el mapa (GPS)
Ruta: Menú > GPS. La pantalla se llama **Google Maps**.
1. En la tarjeta **Filtro de búsqueda** elija la **Compañia** y el **Colaborador**, o déjelos en TODAS para ver todos. Al cambiar la compañía se actualiza la lista de colaboradores.
2. Presione **Ver mapa**.
3. En la tarjeta **Ubicaciones** vea la cantidad de ubicaciones y el mapa con un marcador por cada una. Al pasar el cursor por un marcador se muestran el nombre, la compañía y la fecha.
Mientras la pantalla está abierta, los marcadores se actualizan cada 10 segundos.
Mensajes:
- "No hay ubicaciones para este filtro.": se muestra este aviso en lugar del mapa.
- "Completar los Parametros".
<!-- REVISAR: de dónde sale cada ubicación (aplicación móvil) y qué debe hacer el colaborador para que se registre; qué compañías debe ver cada usuario -->
Ver también: Qué contiene el menú de colaboradores (RRHH).

## Crear una tarea para un colaborador
Ruta: Menú > TASK. La lista se llama **LISTA DE TAREAS**.
1. Presione **Nuevo**. Se abre **TAREA:#**.
2. En la tarjeta **La tarea** escriba el **Titulo** y la **Descripcion**.
3. En la tarjeta **Personas**, en **Emisor** y en **Asignado**, use **Buscar** y **Limpiar**.
4. En la tarjeta **Fechas y estado** revise **Fecha registro** y **Fecha de entrega** (traen la de hoy) e indique **Estado**, **Prioridad** y **Categoria**.
5. Opcional: en la tarjeta **Seguimiento** escriba la **Descripción**, elija la **Situación** y presione **Agregar**. Repita por cada comentario.
6. Opcional: en la tarjeta **Comentario** escriba el **Comentario**.
7. Opcional: en la tarjeta **Más datos** complete **Referencia 1**, **Despues de** y **Orden**.
8. Presione **Guardar** (en el teléfono, en la barra inferior).
Mensajes de validación:
- "Establecer un titulo para la tarea" / "Establecer Fecha al Documento".
- "Seleccione el emisor de la tarea" / "Seleccione a quién asignará la tarea".
- "Este campo no puede estar vacío": al presionar **Agregar** en **Seguimiento** sin descripción.
<!-- REVISAR: significado de Despues de y de Referencia 1; opciones de Situación; efecto de cada Estado -->
Ver también: Modificar o eliminar una tarea, Ver las tareas en el tablero Kanban, Programar una tarea o visita en el calendario.

## Modificar o eliminar una tarea
Ruta: Menú > TASK.
1. Seleccione la tarea en la lista y presione **Editar**. Se abre en otra pestaña. Arriba tiene **Nuevo**, **Atras**, **Eliminar** y **Guardar**.
2. Cambie los datos en las tarjetas y presione **Guardar** (en el teléfono, en la barra inferior).
Comentarios: en la tarjeta **Seguimiento** agregue filas con **Agregar** y quítelas con el botón **Quitar** de cada fila.
Restricciones: si quita todos los comentarios y guarda, los anteriores no se borran. La pantalla lo avisa: "Si guarda sin ninguna fila, los comentarios anteriores no se borran. Para quitar un comentario, deje al menos otra fila."
Archivos: en la tarjeta **Archivos** presione **Abrir archivos**. Esta tarjeta solo aparece al editar.
Eliminar: use **Eliminar** en la lista o al editar, y confirme "Desea eliminar este Registro...". Puede no estar permitido según el estado de la tarea.
<!-- REVISAR: en qué estados se permite eliminar; depende del flujo configurado en la BD -->
Ver también: Crear una tarea para un colaborador, Ver las tareas en el tablero Kanban.

## Ver las tareas en el tablero Kanban
Ruta: Menú > TASK > botón **Kanban**. Se abre **Tablero Kanban**, con una columna por responsable.
Cada tarea muestra título, descripción, **Prioridad**, **Entrega**, **Estado**, **Orden**, el botón **Editar** y el número de documento. El número es solo una etiqueta, no un botón.
Reordenar: solo se puede dentro de la misma columna.
- En PC, arrastre la tarea a su nueva posición.
- En teléfonos y pantallas táctiles, use **Subir** y **Bajar**.
No se puede mover a otro responsable: al soltarla en otra columna aparece "No se puede mover la tarea a otro responsable. Cambie el asignado desde Editar."
Otros botones:
- **Filtrar por Responsable**: muestra solo la columna de esa persona.
- **Agregar Tarea**: abre en otra pestaña la pantalla normal para crear la tarea.
- **Editar**: abre en otra pestaña la pantalla normal de esa tarea.
- **Lista Tarea**: vuelve a **LISTA DE TAREAS**.
- **Actualizar**: vuelve a cargar el tablero.
Mensajes: "No hay tareas pendientes.", "No hay tareas asignadas a ..." y "No se pudo guardar el orden."
<!-- REVISAR: qué tareas considera el tablero (por ejemplo, si excluye las terminadas) -->
Ver también: Crear una tarea para un colaborador, Modificar o eliminar una tarea.

## Configurar el horario de trabajo por departamento (CONFIGURACION DE HORARIOS)
Ruta: Menú > RRHH > **CONFIGURACION DE HORARIOS** (debajo de TASK). La pantalla se llama **CONFIGURACIÓN DE HORARIOS**.
Define, por año, el horario por día del GENERAL y de cada departamento de la empresa, el horario propio de cada colaborador y los feriados. Lo usa PLANILLA > **HORAS**.
1. Arriba elija el **Año**.
2. En la pestaña **Horarios por departamento** configure primero **GENERAL (toda la empresa)** con **Configurar horario general**: es el respaldo de los departamentos sin horario propio y de los colaboradores sin departamento.
3. En un departamento sin horario presione **Configurar horario propio**: se abre una ventana grande.
4. Revise **Vigente desde**: la fecha en que empieza a regir, dentro del año mostrado.
5. En **Horario por día** indique los tramos o use las plantillas Lun–Vie (**Corrida**, **Quebrado**, **Nocturno**, **Medio día**).
6. A la derecha complete **Tolerancia de entrada (min)**, **Tolerancia de salida (min)** y **Horas extra**.
7. Presione **Guardar nuevo horario**. La ventana se cierra y la tarjeta muestra el resumen.
Si ya tiene horario, el botón es **Ver o cambiar horario** y abre en solo lectura: vea Cambiar el horario desde una fecha (Vigente desde).
Si aparece "Horario anterior convertido a tramos", presione **Corregir este horario**, revise los tramos y guarde.
Pestañas: **Horarios por departamento**, **Por colaborador** y **Calendario y feriados**.
Ver también: Cambiar el horario desde una fecha (Vigente desde); Buscar departamentos y estado de las tarjetas de horario; Replicar el año: copiar horarios y feriados a otro año.

## Cambiar el horario desde una fecha (Vigente desde)
Ruta: Menú > RRHH > CONFIGURACION DE HORARIOS > **Ver o cambiar horario** en la tarjeta (GENERAL o departamento), o un colaborador en **Por colaborador**.
La ventana abre en solo lectura. Un cambio desde una fecha no afecta los días anteriores: conservan el horario que tenían.
1. Presione **Cambiar horario desde una fecha**. Se copia el horario actual para que lo modifique.
2. En **Vigente desde** indique la fecha. En GENERAL y departamentos debe ser del año mostrado; en un colaborador puede ser de cualquier año.
3. Cambie los tramos, las tolerancias o las horas extra.
4. Si la fecha ya pasó, marque **Entiendo que cambia días pasados**: se recalculan esos días.
5. Presione **Guardar nuevo horario**. **Cancelar** vuelve a la solo lectura.
Fecha futura: el horario queda **Programado** y empieza solo ese día; la tarjeta muestra "Cambia el ...".
Volver al GENERAL (solo departamentos): presione **Usar el GENERAL desde una fecha**, indique **Vigente desde** y guarde. Desde esa fecha el departamento deja de tener horario propio.
Restricciones y avisos:
- No puede haber dos horarios que empiecen el mismo día: "Ya hay un horario que empieza el ...".
- Si después hay otro horario registrado, el nuevo rige hasta el día anterior a ese.
- "... el año ... ya tiene su propio horario y este cambio no lo modifica. Revíselo.": cambie también el año siguiente si corresponde.
Ver también: Corregir un horario mal digitado (Corregir este horario); Historial de horarios: ver, corregir o eliminar un horario anterior o programado.

## Corregir un horario mal digitado (Corregir este horario)
Ruta: Menú > RRHH > CONFIGURACION DE HORARIOS > **Ver o cambiar horario**, o un colaborador en **Por colaborador**.
Use la corrección solo si el horario se digitó mal. Si el horario de trabajo cambió de verdad, use **Cambiar horario desde una fecha**.
1. Presione **Corregir este horario** (o **Corregir** en el historial, para uno anterior o programado). Debajo del botón se indica qué días se recalculan.
2. Corrija los tramos, las tolerancias, las horas extra o la fecha **Vigente desde**.
3. Si cambia días pasados, marque **Entiendo que cambia días pasados**. Sin la marca aparece "Marque "Entiendo que cambia días pasados" para continuar.".
4. Presione **Guardar corrección**.
Qué cambia: en PLANILLA > HORAS se recalculan las horas, tardanzas y montos de los días que cubre ese horario.
Notas:
- El primer horario de un colaborador rige desde el inicio: se puede corregir, pero su fecha no se cambia.
- No es un cierre de planilla: corregir un horario pasado cambia los reportes de esos días, aunque ya los haya pagado.
- Los permisos ya guardados y el saldo de vacaciones no se recalculan.
Ver también: Cambiar el horario desde una fecha (Vigente desde); Historial de horarios: ver, corregir o eliminar un horario anterior o programado.

## Historial de horarios: ver, corregir o eliminar un horario anterior o programado
Ruta: Menú > RRHH > CONFIGURACION DE HORARIOS > **Ver o cambiar horario**, o un colaborador en **Por colaborador** > **Historial de horarios** (al final de la ventana).
Con más de un horario, el botón **Ver historial** de arriba lleva a la lista. Si está plegada, presione **Mostrar**. Se ven los 3 más recientes; **Ver todos** muestra el resto.
Cada horario indica sus fechas, las horas por semana, sus tramos y su estado: **Anterior**, **Vigente** o **Programado**.
- **Ver**: lo muestra en solo lectura.
- **Corregir**: cambia ese horario (solo si se digitó mal).
- **Eliminar**: lo quita.
Eliminar un horario:
1. Presione **Eliminar**. Se indica qué pasa con esos días y si se recalculan días pasados.
2. Presione **Sí, eliminar**, o **No** para dejarlo.
Al eliminar, el horario anterior se extiende y cubre esos días. Si no hay uno anterior, el departamento usa el GENERAL en esos días; si era el GENERAL, quedan sin horario general.
Restricciones: el primer horario de un colaborador ("Desde el inicio") no se puede eliminar, solo corregir.
Notas: en GENERAL y departamentos el historial es del año mostrado; en un colaborador incluye todos los años. Eliminar un horario pasado cambia los reportes de esos días. Los permisos ya guardados y el saldo de vacaciones no se recalculan.
Ver también: Cambiar el horario desde una fecha (Vigente desde); Corregir un horario mal digitado (Corregir este horario).

## Buscar departamentos y estado de las tarjetas de horario
Ruta: Menú > RRHH > CONFIGURACION DE HORARIOS > pestaña **Horarios por departamento**.
Indicadores de arriba: **Horarios configurados**, **Horario general**, **Deptos. sin horario propio**, los feriados del año y **Cambios sin guardar**.
Buscar: escriba en **Buscar departamento** o marque **Solo departamentos sin horario propio**. Debajo se indica cuántas tarjetas se muestran. Si nada coincide: "Ningún departamento coincide con el filtro.".
Cada tarjeta es un resumen del horario que rige hoy (en otro año, el último del año pasado o el primero del año futuro).
Estado de cada tarjeta: **Configurado**, **Usa el general** o **Sin horario**. Además puede mostrar:
- "Cambia el ...": hay un cambio programado desde esa fecha.
- "2 horarios en ...": tuvo o tendrá varios horarios en el año.
- "Vigente desde ...": cuándo empezó el horario actual.
Contenido:
- Con horario: horas por semana, tolerancia de entrada y de salida, y los tramos de Lun a Dom.
- Usa el general: las horas por semana y los tramos del GENERAL.
- Sin horario: "No tiene horario propio y no hay horario general en ...".
Botón de la tarjeta: **Ver o cambiar horario** (si ya tiene horario), **Configurar horario general** o **Configurar horario propio**.
Si cambia de año con cambios sin guardar aparece **Cambios sin guardar**, con **Seguir editando** y **Descartar y continuar**.
Si la empresa no tiene horario GENERAL para el año, se avisa que los departamentos sin horario propio quedan sin horario.
Ver también: Configurar el horario de trabajo por departamento (CONFIGURACION DE HORARIOS); Cambiar el horario desde una fecha (Vigente desde).

## Ventana de edición del horario: cerrar sin guardar y uso en el teléfono
Ruta: Menú > RRHH > CONFIGURACION DE HORARIOS > **Ver o cambiar horario** / **Configurar horario propio** en una tarjeta, o un colaborador en la pestaña **Por colaborador**.
El horario de un departamento, del GENERAL o de un colaborador se ve y se cambia en una ventana grande. Si ya hay horario, abre en solo lectura y los botones de **Vigencia** permiten cambiarlo. Arriba se ven el nombre, el año y, si hay cambios, la etiqueta **Sin guardar**.
Cerrar la ventana: con la **✕**, con la tecla **Esc** o con **Cerrar**. Si hay cambios sin guardar, dentro de la ventana aparece "Hay cambios sin guardar en el horario de .... Si cierra, se pierden." con:
- **Seguir editando**: vuelve al horario sin perder nada.
- **Descartar y cerrar**: pierde los cambios y cierra.
Si en lugar de cerrar presiona **Cancelar** u otra acción con cambios sin guardar, el botón dice **Descartar y continuar**.
Botones de abajo: en solo lectura, **Cerrar**; al cambiar o corregir, **Cancelar** y **Guardar nuevo horario** o **Guardar corrección**.
En el teléfono:
- La ventana ocupa toda la pantalla; el encabezado (con la **✕**) y los botones de abajo siempre quedan visibles.
- Los días de la semana se ven uno por fila.
- El **Historial de horarios** aparece plegado; presione **Mostrar**.
- En **Por colaborador** el **Origen del horario** aparece primero, antes del horario.
Ver también: Buscar departamentos y estado de las tarjetas de horario; Configurar el horario propio de un colaborador (pestaña Por colaborador).

## Configurar el horario por día con tramos (Horario por día)
Ruta: Menú > RRHH > CONFIGURACION DE HORARIOS > **Ver o cambiar horario** (o **Configurar horario propio**) en la tarjeta del GENERAL o del departamento, o pestaña **Por colaborador** con **Horario propio** > **Horario por día**. Si abre en solo lectura, presione primero **Cambiar horario desde una fecha** o **Corregir este horario**.
Cada día, de **Lunes** a **Domingo**, tiene sus propios tramos (bloques de trabajo con **Entrada** y **Salida**).
1. En el día presione **+ tramo**. El primero trae 08:00 am a 12:00 pm; los siguientes empiezan una hora después del anterior. Máximo 4 tramos por día. El botón al lado de la hora cambia entre **A.M.** (amarillo) y **P.M.** (azul).
2. Escriba la **Entrada** y la **Salida** del tramo. Escriba la hora (ej. 09:30 o 930) y use el botón **am** / **pm**. Para quitarlo presione la **x** (**Quitar tramo**).
3. Si el día tiene un solo tramo, indique **Almuerzo (min)** (0 a 240). Con varios tramos aparece "Con varios tramos el tiempo entre ellos es la pausa: no se descuenta almuerzo."
4. Para dejar el día sin trabajo presione **Libre**: se ve "Libre (sin tramos)".
5. Presione **Guardar nuevo horario** (o **Guardar corrección**).
Arriba de cada día se ven sus horas y abajo el **Total de la semana**.
Si la salida es menor que la entrada, el tramo termina al día siguiente y se ve "termina al día siguiente (+1)". Si un tramo empieza después de la medianoche, se ve "inicia al día siguiente (+1)".
Ejemplo: Lunes con un tramo de 08:00 am a 05:00 pm y almuerzo 60 = 8 h; Sábado de 08:00 am a 12:00 pm = 4 h; Domingo **Libre**.
Ver también: Usar plantillas y copiar un día a otros días del horario; Configurar un horario quebrado (mañana y tarde); Configurar un turno nocturno que pasa la medianoche; Mensajes de validación del horario por tramos.

## Usar plantillas y copiar un día a otros días del horario
Ruta: Menú > RRHH > CONFIGURACION DE HORARIOS > **Horario por día**.
Plantillas para toda la semana laboral: en **Plantillas para Lun–Vie** presione una; reemplaza los tramos de lunes a viernes:
- **Corrida**: 08:00 am a 05:00 pm, almuerzo 60 min.
- **Quebrado**: 08:00 am a 12:00 pm y 02:00 pm a 06:00 pm.
- **Nocturno**: 09:00 pm a 03:00 am (+1).
- **Medio día**: 08:00 am a 12:00 pm.
Plantilla para un solo día:
1. En el día presione **Plantilla**. Se abre **Aplicar al** (día).
2. Presione la plantilla; reemplaza los tramos de ese día.
Copiar un día a otros:
1. Arme el día de origen y presione **Copiar este día a…**.
2. Marque los días destino, o use **Lun–Vie** o **Todos** (el día de origen no se marca).
3. Presione **Copiar**. Los tramos y el almuerzo reemplazan los de los días marcados. **Cancelar** cierra sin copiar.
Después presione **Guardar nuevo horario** (o **Guardar corrección**) en la ventana.
Ejemplo: aplique **Corrida** a Lun–Vie y luego, en el Sábado, la plantilla **Medio día**.
Ver también: Configurar el horario por día con tramos (Horario por día).

## Configurar un horario quebrado (mañana y tarde)
Ruta: Menú > RRHH > CONFIGURACION DE HORARIOS > **Horario por día**.
Horario quebrado: el colaborador trabaja en dos o más tramos el mismo día, con un tiempo libre en medio (por ejemplo de 08:00 am a 12:00 pm y de 02:00 pm a 06:00 pm).
1. Presione la plantilla **Quebrado** en **Plantillas para Lun–Vie**, o en el día presione **+ tramo** dos veces y escriba las horas.
2. Revise que cada tramo diga **Tramo 1**, **Tramo 2**, etc., con su **Entrada** y **Salida**.
3. Presione **Guardar nuevo horario** (o **Guardar corrección**).
Cómo se calcula:
- Las horas del día son la suma de los tramos (en el ejemplo, 8 h).
- No se descuenta almuerzo: el tiempo entre tramos es la pausa, no se paga y no es hora extra.
- Las tolerancias se aplican en cada tramo: en la entrada de la mañana y en la de la tarde.
- Si el colaborador no marca en un tramo y no tiene permiso, el día queda **Incompleto** y ese tramo se pierde.
Restricciones: máximo 4 tramos por día; los tramos no pueden cruzarse.
Ver también: Turno nocturno y horario quebrado en el reporte de horas; Mensajes de validación del horario por tramos.

## Configurar un turno nocturno que pasa la medianoche
Ruta: Menú > RRHH > CONFIGURACION DE HORARIOS > **Horario por día**.
Un turno que empieza un día y termina el siguiente (por ejemplo de 09:00 pm a 03:00 am) se configura en el día en que empieza.
1. En el día en que inicia el turno escriba la **Entrada** (09:00 pm) y la **Salida** (03:00 am), o use la plantilla **Nocturno**.
2. Verifique que aparezca "termina al día siguiente (+1)".
3. Presione **Guardar nuevo horario** (o **Guardar corrección**).
Ejemplo: si el turno es de lunes a viernes de 09:00 pm a 03:00 am, póngalo en Lunes a Viernes; el sábado de madrugada pertenece al turno del viernes. Sábado y Domingo quedan **Libre**.
Cómo se cuenta: todo el turno pertenece al día en que inicia (fila del reporte, feriado, día libre y semana del tope de horas extra). Las marcas de la madrugada se muestran con "(+1)".
Restricciones:
- Un tramo dura como máximo 16 horas, y del inicio del primer tramo al fin del último no puede pasar de 24 horas.
- El turno no puede terminar después de que inicia el primer tramo del día siguiente.
Ver también: Turno nocturno y horario quebrado en el reporte de horas; Mensajes de validación del horario por tramos.

## Configurar el horario propio de un colaborador (pestaña Por colaborador)
Ruta: Menú > RRHH > CONFIGURACION DE HORARIOS > pestaña **Por colaborador** (o **Editar horario** en la ficha del colaborador).
1. En **Buscar colaborador** escriba el **Código o nombre** y presione **Buscar**. La lista muestra el origen (**Propio**, **Departamento**, **General** o **Sin horario**) y las horas por semana.
2. Toque el colaborador: se abre una ventana grande en solo lectura.
3. Presione **Cambiar horario desde una fecha** e indique **Vigente desde** (de cualquier año).
4. En **Origen del horario** elija **Horario del departamento** u **Horario propio**.
5. Con **Horario propio**, presione **Partir del horario del departamento** para copiarlo, o arme los tramos. En **Tolerancia (min)** indique los minutos de gracia al llegar.
6. Presione **Guardar nuevo horario**. La ventana se cierra.
Notas:
- El horario propio no se limita al año: rige desde su fecha hasta que empiece otro. Los días anteriores conservan el que tenían.
- Pasar de horario del departamento a propio (o al revés) también rige desde una fecha.
- El primer horario rige desde el inicio: no se elimina ni cambia de fecha; solo se corrige con **Corregir este horario**.
- Con **Horario del departamento**, cada día usa el horario que tenía el departamento en esa fecha; la ventana muestra el actual.
- Con horario propio las horas extra no tienen tope y se pagan al costo por hora.
Ver también: Cambiar el horario desde una fecha (Vigente desde); Corregir un horario mal digitado (Corregir este horario); Historial de horarios: ver, corregir o eliminar un horario anterior o programado.

## Tolerancia de entrada y de salida de un horario (llegada tarde y horas extra)
Ruta: Menú > RRHH > CONFIGURACION DE HORARIOS > **Ver o cambiar horario** en la tarjeta del departamento > **Tolerancias** (a la derecha de la ventana).
Las tolerancias se aplican en cada tramo (en horario quebrado, en la entrada y salida de la mañana y de la tarde).
- **Tolerancia de entrada (min)**: minutos de gracia para llegar. Dentro de ella es puntual (sin tardanza ni descuento); si la pasa, la tardanza se cuenta desde la hora de entrada del tramo. Ejemplo: entrada 08:00 am y 10 min: llega 08:08 am = puntual; llega 08:15 am = 15 min tarde.
- **Tolerancia de salida (min)**: minutos de gracia al salir. Si sale antes, dentro de ella, el tramo cuenta completo. Si sale después sin pasar la tolerancia, esos minutos no son hora extra; si la pasa, cuentan todos. Ejemplo: salida 05:00 pm y 10 min: sale 04:55 pm = completo; sale 05:08 pm = 0 extra; sale 05:25 pm = 25 min extra.
- Antes de la entrada es igual: llegar temprano sin pasar la tolerancia de entrada no es hora extra; si la pasa, cuenta todo.
- 0 = sin gracia. El icono **?** junto a cada tolerancia explica su uso.
Ver también: Configurar el horario de trabajo por departamento (CONFIGURACION DE HORARIOS); Horas extra, feriados y qué horario se usa en el reporte de horas.

## Horas extra de un horario (tope semanal, costo y factor)
Ruta: Menú > RRHH > CONFIGURACION DE HORARIOS > pestaña **Horarios por departamento** > **Ver o cambiar horario** en la tarjeta del departamento > **Horas extra** (a la derecha de la ventana).
Las horas de cada día salen de sus tramos (ver Configurar el horario por día con tramos (Horario por día)).
- **Máx. horas extra por semana**: tope de lunes a domingo; lo que pase del tope no se paga. 0 = sin tope.
- **Costo hora extra**: si indica un valor, se paga ese monto fijo por cada hora extra (no usa el factor). Si lo deja en 0, se usa el costo/hora de cada colaborador (Costo/H de su ficha) × factor.
- **Factor hora extra** (por defecto 2): si el costo es 0 se paga el costo/hora del colaborador × factor.
Mensajes de validación:
- "La tolerancia de entrada debe ser un entero de 0 a 240 minutos." (igual con la de salida).
- "El máximo de horas extra por semana debe ser 0 o mayor."
- "El costo de la hora extra debe ser 0 o mayor." / "El factor de hora extra debe ser 0 o mayor."
Ver también: Configurar el horario de trabajo por departamento (CONFIGURACION DE HORARIOS); Mensajes de validación del horario por tramos; Horas extra, feriados y qué horario se usa en el reporte de horas.

## Mensajes de validación del horario por tramos
Ruta: Menú > RRHH > CONFIGURACION DE HORARIOS > **Horario por día** > **Guardar nuevo horario** (o **Guardar corrección**).
El error aparece en rojo en el día con problema. Cada mensaje empieza con el día y el número de tramo:
- "Indique los tramos de al menos un dia.": todos los días están libres.
- "Lunes, tramo 1: la hora de entrada debe tener el formato HH:MM." (igual con la hora de salida).
- "Lunes, tramo 1: la hora de entrada y la de salida no pueden ser iguales."
- "Lunes, tramo 1: un tramo no puede durar mas de 16 horas."
- "Lunes: se permiten como maximo 4 tramos por dia."
- "Lunes: los tramos 1 y 2 se cruzan.": el segundo tramo empieza antes de que termine el primero.
- "Lunes: del inicio del primer tramo al fin del ultimo no puede pasar de 24 horas."
- "Lunes, tramo 1: el almuerzo debe ser un numero entero de 0 a 240 minutos."
- "Lunes: el almuerzo (60 min) debe ser menor que la duracion del tramo (45 min)."
- "Viernes: el ultimo tramo termina despues de que inicia el primer tramo del Sabado.": un turno nocturno se cruza con el día siguiente.
- "La tolerancia debe ser un entero de 0 a 240 minutos." (horario propio).
Si aparece "formato de tramos invalido. Actualice la pantalla (Ctrl+F5).", recargue la pantalla con Ctrl+F5.
Ver también: Configurar el horario por día con tramos (Horario por día); Configurar un turno nocturno que pasa la medianoche.

## Registrar los feriados del año (calendario de feriados)
Ruta: Menú > RRHH > CONFIGURACION DE HORARIOS > pestaña **Calendario y feriados**.
Calendario del **Año** elegido. Leyenda: **Feriado de fecha fija**, **Feriado móvil (revisar fecha cada año)**, **Feriado local (departamento del país)** (franja diagonal), **Hoy** y **Fin de semana**.
1. Haga clic en un día o presione **Agregar feriado**. Se abre **Nuevo feriado** (si el día ya tiene feriado, **Editar feriado**).
2. Indique **Fecha** (del año elegido) y **Nombre**.
3. Deje marcada **Fecha fija cada año**; desmárquela en los móviles, como Semana Santa.
4. En **Alcance** elija **Nacional (todo el país)** o **Solo algunos departamentos del país** y marque cuáles. Al editar, elija en la lista Nacional o un solo departamento del país.
5. Presione **Guardar**.
A quién aplica: el nacional, a todos. El local, solo a los que tienen ese **Departamento del pais** en su ficha (dónde trabaja), no al departamento de la empresa; sin él, solo reciben los nacionales.
Filtro **Feriados que aplican en (departamento del país)**: **Todos los feriados**, **Solo nacionales** o un departamento (nacionales + locales).
Lista **Feriados de** (año): **Fecha**, **Día**, **Nombre**, **Alcance** (**Nacional** o el departamento del país), **Tipo**, **Editar** y eliminar.
Mensajes: "Indique la fecha del feriado.", "La fecha debe pertenecer al año ...", "Escriba el nombre del feriado.", "Marque al menos un departamento del país o elija Nacional." y "Ya existe un feriado el ... para ...".
Nota: los feriados locales registrados por departamento de la empresa en la versión anterior quedaron inactivos; vuelva a registrarlos por departamento del país.
Ver también: Replicar el año: copiar horarios y feriados a otro año; Horas extra, feriados y qué horario se usa en el reporte de horas.

## Replicar el año: copiar horarios y feriados a otro año
Ruta: Menú > RRHH > CONFIGURACION DE HORARIOS > botón **Replicar año**.
1. En **Copiar desde** elija el año de origen (los años sin datos dicen "(sin datos)").
2. En **Hacia el año** escriba el año destino.
3. En **Qué copiar** marque **Horarios por departamento (incluye el general)**, **Feriados** o ambos.
4. Opcional: marque **Sobrescribir lo que ya existe en el año destino**. Sin marcar, solo se copia lo que falta y se omite lo que ya existe. Marcada, aparece un aviso rojo: se reemplazan todos los horarios del año destino, también los que empiezan a mitad de año o están programados, y se dan de baja sus feriados.
5. Presione **Replicar**.
Resultado: **Horarios copiados**, **Horarios omitidos (ya existían)**, **Feriados copiados**, **Feriados omitidos (ya existían)** y, si los hay, **Feriados no copiados** con el motivo.
Notas:
- Cada año tiene su horario. De cada departamento (y del GENERAL) se copia solo el vigente al 31 de diciembre del año de origen, con sus tramos, tolerancias y horas extra; rige desde el 1 de enero del año destino.
- Los horarios propios de los colaboradores no se replican: no se limitan al año y siguen hasta que empiece otro.
- Los feriados se copian con el mismo día, mes y alcance. Los móviles (como Semana Santa) también: revise sus fechas en el año destino.
- El 29 de febrero no se copia a un año que no es bisiesto; aparece en **Feriados no copiados**.
Mensajes: "Indique años válidos (2000 a 2100).", "El año destino debe ser distinto al de origen." y "Marque qué desea copiar: horarios, feriados o ambos.".
Ver también: Configurar el horario de trabajo por departamento (CONFIGURACION DE HORARIOS); Registrar los feriados del año (calendario de feriados).

## Seguridad: qué contiene el menú SEGURIDAD
Ruta: Menú > SEGURIDAD.
El menú SEGURIDAD agrupa las opciones para controlar quién entra a posMe y qué puede hacer:
- **SALIR**: cerrar la sesión.
- **ROLES**: crear roles y definir a qué pantallas tienen acceso.
- **USUARIOS**: crear los usuarios, asignarles rol, sucursal, bodegas y cajas.
- **EDITAR PERFIL**: cambiar su propia contraseña y correo.
- **CONFIG. NOTI**: configurar recordatorios periódicos (notificaciones).
- **CONFIGURACIONES**: datos de la compañía, parámetros, configuración de pantallas, plantillas de impresión, archivos de configuración, logos y reset (limpiar la base de datos y renombrar la carpeta del sistema) (solo administradores).
- **SUCURSAL**: crear y editar las sucursales de la empresa.
- **LOG SESSION**: ver las últimas sesiones y la actividad de un usuario.
- **ACTUALIZAR**: uso exclusivo del equipo de soporte de posMe.
Lo que cada persona ve en el menú depende de los permisos de su rol.

## Iniciar sesión en posMe
Ruta: pantalla de inicio de posMe.
1. Escriba su **Usuario** y su **Contraseña**.
2. Marque **Recordarme** si quiere que posMe guarde su usuario y su contraseña en ese equipo (se guardan cifrados durante 30 días).
3. Presione **Ingresar**.
Notas: si posMe pide **Permiso de ubicación requerido**, debe permitir la ubicación en el navegador para poder entrar. Si los datos son incorrectos se muestra un mensaje y no se ingresa. Si no tiene usuario, pídalo al administrador de su empresa.
Con **Recordarme** activo, la próxima vez el usuario aparece escrito y la contraseña figura como **Guardada**: solo presione **Ingresar**. La contraseña guardada no se puede ver con el ojo. Para usar otra contraseña, bórrela y escriba la nueva; para que posMe deje de recordarlo, desmarque **Recordarme** e ingrese. No use **Recordarme** en equipos compartidos.
Para pagar la suscripción, active **Pagar suscripción**, elija la **Cantidad de meses** y presione **Pagar**.
Según la configuración de su empresa, después de presionar **Ingresar** puede aparecer la pantalla **Esperando autorización**: el administrador debe aprobar su ingreso (ver Ingresar con autorización del administrador).

## Ingresar con autorización del administrador (Esperando autorización)
Ruta: pantalla de inicio de posMe > **Ingresar**.
Solo aplica si su empresa exige que el administrador autorice cada ingreso. Si no lo exige, el ingreso es igual que siempre.
1. Escriba su **Usuario** y su **Contraseña** y presione **Ingresar**.
2. Si los datos son correctos aparece **Esperando autorización** con su **Usuario**, la **Compañía** y la hora en que **Vence** la solicitud; el aviso indica que se envió un correo al administrador.
3. Espere sin cerrar la pantalla: posMe revisa sola cada 5 segundos y, cuando el administrador autoriza, muestra "Ingreso autorizado" y entra automáticamente.
4. Si ya no quiere entrar, presione **Cancelar solicitud**.
Si el administrador rechaza el ingreso o la solicitud vence, se muestra el mensaje ("Ingreso rechazado" o "Solicitud vencida") y el botón **Volver al inicio de sesión**; ingrese de nuevo para generar otra solicitud.
Notas: la solicitud vence a los 15 minutos, salvo que su empresa configure otro tiempo. No necesitan autorización el usuario superadmin ni las personas que autorizan los ingresos, salvo que la empresa esté configurada para que todos los usuarios (incluido el administrador) pidan autorización. La pantalla se adapta al teléfono, la tableta y la computadora. Si aparece "El ingreso requiere autorización del administrador, pero no hay correos de autorización configurados", contacte al administrador de su empresa.
Ver también: Autorizar o rechazar el ingreso de un usuario (correo del administrador).

## Autorizar o rechazar el ingreso de un usuario (correo del administrador)
Ruta: correo "Autorizar ingreso: <compañía> - <usuario>".
Cuando un usuario intenta entrar y la empresa exige autorización, posMe envía un correo a los autorizadores: los correos configurados por la empresa o, si no hay ninguno, los usuarios administradores de la compañía que tengan correo.
1. Abra el correo. Trae el **Usuario**, la **Compañía**, la **Fecha** del intento, la **IP**, el **Equipo** (sistema y navegador) y la hora en que **Vence**. Se lee bien en el teléfono y en la computadora.
2. Presione el botón **Revisar y autorizar el ingreso**. Se abre la página **Autorización de ingreso** con los datos de la **Solicitud de ingreso** (**Usuario**, **Compañía**, **Equipo**, **Fecha**, **Vence**).
3. Presione **Autorizar** para dejarlo entrar o **Rechazar** para negarle el ingreso. Abrir el enlace no autoriza: hay que presionar un botón.
Notas: el enlace sirve una sola vez. Si otro administrador ya respondió, la página indica "Este ingreso ya fue autorizado." o "Este ingreso ya fue rechazado."; si venció, indica que el usuario debe intentar ingresar de nuevo.
Consejo: si no reconoce el intento, rechácelo y cambie la contraseña del usuario en SEGURIDAD > USUARIOS.
Ver también: Ingresar con autorización del administrador (Esperando autorización); Parámetros de la empresa: Autorización de ingreso y correos automáticos.

## Olvidé mi contraseña (reenviar contraseña)
Ruta: pantalla de inicio de posMe > **¿Olvidaste tu contraseña?**
1. En la pantalla de inicio presione **¿Olvidaste tu contraseña?**.
2. En la ventana **Recuperar contraseña** escriba el correo registrado en su usuario y presione **Enviar**.
3. Cuando aparezca **Revisa tu correo**, abra el mensaje: trae su usuario, su contraseña y el botón **Iniciar sesión**.
Si no llega en unos minutos, revise la carpeta de spam. Si el correo no está registrado, posMe lo indica. Si aun así no recibe el correo, pida al administrador de su empresa que le asigne una nueva contraseña en SEGURIDAD > USUARIOS.

## Cerrar sesión (salir, salgo de posMe)
Ruta: Menú > SEGURIDAD > SALIR.
1. Entre a SEGURIDAD > SALIR. posMe cierra la sesión y vuelve a la pantalla de inicio.
Así es como se sale de posMe o se cambia de usuario.
Cierre siempre la sesión al terminar, sobre todo en equipos compartidos.

Sesión en un solo equipo (me sacó del sistema, sesión iniciada en otro equipo): si su empresa tiene activo el parámetro CORE_SESSION_UNIQUE, un usuario solo puede estar dentro de posMe en un equipo a la vez. Si entra con el mismo usuario en otro equipo, el primer equipo vuelve a la pantalla de inicio de sesión con el mensaje "Su sesión fue cerrada porque el usuario inició sesión en otro equipo.". Esto pasa aunque esté en cualquier pantalla y sin tocar nada, en pocos segundos (el tiempo lo define el parámetro CORE_SESSION_UNIQUE_INTERVAL, 30 segundos por defecto). Lo que no haya guardado en ese equipo se pierde. Si no fue usted quien entró en el otro equipo, cambie su contraseña.

## Cambiar mi contraseña o mi correo (editar perfil)
Ruta: Menú > SEGURIDAD > EDITAR PERFIL.
1. Entre a SEGURIDAD > EDITAR PERFIL. Se abre **Mi perfil** con su **Codigo** y el **Colaborador** asociado.
2. En **Datos de acceso** cambie el **Password** y/o el **Email**. El **Nickname** es su nombre de usuario.
3. Presione **Guardar**.
4. Cierre sesión y vuelva a entrar con la nueva contraseña.
El botón **Imprimir** imprime los datos del perfil.

## Crear un usuario (creo un usuario nuevo)
Ruta: Menú > SEGURIDAD > USUARIOS.
1. En la **Lista de Usuarios** presione **Nuevo**. Se abre **Nuevo usuario**.
2. Pestaña **Informacion General**:
   - **Datos de acceso**: **Nickname** (nombre con el que entrará), **Password** y **Email**.
   - **Rol y ubicacion**: elija el **Rol** (define sus permisos), la **Sucursal** y la **Caja**.
   - **Entidad**: presione **Buscar** y elija el colaborador (empleado) al que pertenece el usuario.
   - Marque **Usa telefono (Mobile)** si trabajará desde un teléfono.
3. Pestaña **Bodegas**: presione **Agregar** y elija de la **Lista de Bodegas** las bodegas con las que podrá trabajar.
4. Pestaña **Cajas**: presione **Agregar** y elija de la **Lista de Cajas** las cajas que podrá usar.
5. Presione **Guardar**.
Notas: para quitar una bodega o caja, toque la fila para seleccionarla y presione **Quitar seleccionada**. El usuario solo ve el menú que permite su rol (ver Roles).

## Modificar o eliminar un usuario
Ruta: Menú > SEGURIDAD > USUARIOS.
1. Busque el usuario en la lista (campo **Buscar usuario…**) y ábralo.
2. Cambie lo necesario en las pestañas **Informacion General**, **Bodegas**, **Cajas** o **Notificaciones** (pestaña para asignarle notificaciones con **Agregar**).
3. Presione **Guardar**.
4. Para dar de baja al usuario presione **Eliminar** y confirme; ya no podrá entrar a posMe.
Para cambiar la contraseña de otro usuario escriba la nueva en **Password** y guarde.
Restricciones: se requiere permiso de editar o eliminar en USUARIOS; si su permiso es **Propios**, solo puede modificar o eliminar los usuarios que usted creó.
Notas: los datos de la compañía, los parámetros, la configuración de pantallas y las plantillas ya no están en la pantalla del usuario; ahora se editan en SEGURIDAD > CONFIGURACIONES (ver Abrir la configuración de la empresa).

## Cambiar los colores del menú y la barra de un usuario (Tema / Colores)
Ruta: Menú > SEGURIDAD > USUARIOS.
1. Presione **Nuevo** o abra el usuario de la lista.
2. Entre a la pestaña **Tema / Colores**.
3. En **Combinaciones listas** elija una: **Grafito + Esmeralda**, **Índigo**, **Vino**, **Carbón + Naranja**, **Bosque** o **Azul original**.
4. Si quiere, ajuste cada color: **Barra superior**, **Menú (arriba)**, **Menú (abajo)**, **Acento** y **Texto menú**.
5. Los cambios se ven de inmediato en la misma pantalla como vista previa, pero aún no están guardados.
6. Presione **Guardar**.
Para volver al tema original del sistema presione **Restablecer original** y luego **Guardar**.
Notas: solo cambian la barra superior y el menú izquierdo; el resto del sistema se ve igual. El tema se aplica en todas las pantallas cuando ese usuario inicia sesión. Si edita su propio usuario, lo ve de inmediato sin volver a entrar; si edita a otro usuario, este lo verá en su próximo inicio de sesión. Un usuario sin tema se ve como siempre.

## Abrir la configuración de la empresa (SEGURIDAD > CONFIGURACIONES)
Ruta: Menú > SEGURIDAD > CONFIGURACIONES.
Aquí el administrador edita los datos y ajustes que afectan a toda la compañía.
1. Entre a SEGURIDAD > CONFIGURACIONES. Arriba se ve **Configuración de la empresa**, el nombre de su compañía y la marca **Tipo:** con el tipo de empresa (en color ámbar si es una empresa demo).
2. Elija una sección presionando su tarjeta: **Compañía**, **Parámetros** (muestra cuántos parámetros modificó sin guardar), **Configuración pantallas**, **Plantillas**, **Logos**, **File System** o **Reset** (estas dos últimas solo el administrador del sistema). En el teléfono elija la sección en la lista **Sección**.
3. Haga los cambios y guarde con el botón de esa sección: no hay un botón Guardar general.
4. Si cambia de sección con parámetros, tarjetas o un archivo de configuración modificados sin guardar, posMe pide confirmación. Si cierra o recarga la pestaña del navegador con cambios pendientes, el navegador avisa.
Notas: la dirección de la página recuerda la sección abierta, así puede guardarla en favoritos. Si la opción no aparece en el menú tras asignársela, cierre sesión y vuelva a entrar.
Restricciones: el menú solo aparece a los roles con permiso en esa opción (normalmente los roles administrador o administrador de compañía). Sin ese permiso, entrar por la dirección muestra un error de acceso.
Ver también: Cambiar los datos de la compañía; Ver los parámetros de la empresa; Editar la configuración de pantallas de la empresa; Editar las plantillas de impresión de la empresa; Ver y editar los archivos de configuración del sistema; Cambiar los logos de reportes y tickets; Limpiar la base de datos y Renombrar la carpeta del sistema (sección Reset).

## Cambiar los datos de la compañía: nombre, abreviatura y dirección (sección Compañía)
Ruta: Menú > SEGURIDAD > CONFIGURACIONES > sección **Compañía**.
1. Entre a SEGURIDAD > CONFIGURACIONES y presione la tarjeta **Compañía**.
2. En **Datos de la compañía** cambie **Nombre** (obligatorio), **Abreviatura** o **Dirección**.
3. Presione **Guardar compañía**. Se guarda al instante y afecta a toda la compañía.
Restricciones: solo cambia la compañía con la que inició sesión. No admite emojis.

## Ver los parámetros de la empresa (sección Parámetros)
Ruta: Menú > SEGURIDAD > CONFIGURACIONES > sección **Parámetros**.
Son los parámetros configurables de la EMPRESA: afectan a toda la compañía.
1. Entre a SEGURIDAD > CONFIGURACIONES y presione la tarjeta **Parámetros**.
2. Cada parámetro se muestra en una tarjeta con su nombre (y debajo el nombre técnico y su tipo), su **ID**, la **Descripcion** y el **Valor** en campos de solo lectura (los textos largos se ven completos, sin desplazarse a los lados) y el **Valor personalizado** (editable).
3. Use **Buscar** para filtrar por nombre, descripción, valor o ID; puede escribir varias palabras.
4. Escriba o elija el **Valor personalizado** (ver la sección siguiente) y presione **Guardar parámetros**.
5. **Recargar** vuelve a leer los valores; si hay cambios sin guardar, pide confirmar.
Notas: el valor personalizado queda registrado como referencia; el **Valor** de la empresa no se cambia desde aquí.
Ver también: Abrir la configuración de la empresa (SEGURIDAD > CONFIGURACIONES).

## Cambiar el valor personalizado de un parámetro (sección Parámetros)
Ruta: Menú > SEGURIDAD > CONFIGURACIONES > sección **Parámetros**.
El control de **Valor personalizado** depende del tipo del parámetro:
- Verdadero/Falso: lista **Seleccione** / **Verdadero** / **Falso**.
- Entero: solo números.
- Decimal: números con punto decimal.
- Fecha: calendario (formato aaaa-mm-dd).
- Lista de opciones: lista con las opciones definidas.
- Texto: campo de texto de hasta 300 caracteres; admite acentos y ñ, pero no emojis.
1. Cambie el valor en las tarjetas que necesite; las tarjetas modificadas se resaltan y la tarjeta **Parámetros** muestra cuántos cambió.
2. Presione **Guardar parámetros**: el botón muestra cuántos parámetros cambió y guarda solo esos.
3. Si algún valor es inválido se marca en rojo y no se guarda ninguno hasta que lo corrija.
Notas: dejar el campo vacío o en **Seleccione** quita el valor personalizado. Si cambia de sección o cierra la pestaña sin presionar **Guardar parámetros**, posMe o el navegador le avisan.

## Editar la configuración de pantallas de la empresa (sección Configuración pantallas)
Ruta: Menú > SEGURIDAD > CONFIGURACIONES > sección **Configuración pantallas**.
Muestra los textos y ajustes de pantalla propios del tipo de su empresa (etiquetas, controles, opciones de impresión). Afectan a toda la compañía.
1. Entre a SEGURIDAD > CONFIGURACIONES y presione la tarjeta **Configuración pantallas**.
2. Cada registro es una tarjeta con su nombre, la marca **Empresa**, su **ID**, el **Controlador**, **Metodo**, **Elemento** y **Tipo**, y el valor en un cuadro de texto amplio.
3. Use **Buscar** para filtrar por nombre, controlador, elemento o valor.
4. Cambie el valor de la tarjeta que necesite (se resalta); entonces aparece el botón verde **Guardar** de esa misma tarjeta: presiónelo. Cada tarjeta se guarda por separado.
5. Presione **Llenar valores no existentes** para traer los registros de la configuración base (demo) que su empresa todavía no tiene. Aparecen arriba con la marca **Nuevo (demo)** y el valor de demo; solo se agregan a la empresa cuando presiona **Guardar** en cada una.
6. **Recargar** vuelve a leer los registros; si hay cambios o tarjetas nuevas sin guardar, pide confirmar.
Restricciones: el valor admite hasta 4000 caracteres, con acentos, ñ, comillas y HTML, pero no emojis.
Notas: los registros de demo nunca se modifican desde aquí, salvo que la empresa sea de tipo demo (en ese caso se muestra un aviso). Algunas pantallas leen esta configuración al iniciar sesión: si un cambio no se ve, cierre sesión y vuelva a entrar.

## Editar las plantillas de impresión de la empresa (sección Plantillas)
Ruta: Menú > SEGURIDAD > CONFIGURACIONES > sección **Plantillas**.
Muestra las plantillas de impresión y textos largos (HTML de facturas, recibos, comandas, carnet, etc.) del tipo de su empresa.
1. Entre a SEGURIDAD > CONFIGURACIONES y presione la tarjeta **Plantillas**.
2. Cada plantilla es una tarjeta con su nombre, **ID**, **Controlador**, **Metodo**, **Elemento** y **Tipo**, y el contenido completo en un cuadro de texto grande que puede agrandar desde la esquina.
3. Edite el contenido; el botón verde **Guardar** de la tarjeta aparece solo cuando hay cambios. Presiónelo para guardar.
4. Con **Llenar valores no existentes** aparecen las plantillas de demo que su empresa no tiene, marcadas **Nuevo (demo)**; guarde cada una que quiera usar como propia de la empresa.
5. Use **Buscar** y **Recargar** igual que en la sección Configuración pantallas.
6. **Abrir editor visual** abre el editor de plantillas en otra pestaña; el contenido se pasa entre el editor y la tarjeta copiando y pegando.
Notas: si la empresa no tiene una plantilla propia, posMe usa la de demo. Revise la impresión después de guardar: un error en el HTML de la plantilla se refleja en el documento impreso.

## Ver y editar los archivos de configuración del sistema (sección File System)
Ruta: Menú > SEGURIDAD > CONFIGURACIONES > sección **File System**.
Muestra los archivos de configuración (carpeta app/Config) de esta instalación de posMe.
1. Entre a SEGURIDAD > CONFIGURACIONES y presione la tarjeta **File System**.
2. La lista muestra cada archivo con su tamaño y fecha de modificación. La marca **Solo lectura** (por ejemplo Routes.php y Services.php) indica que solo se puede consultar. La marca **Crítico** (Constants, Database, App, Autoload y Filters) indica que un error en ese archivo puede dejar caído el sistema. **Actualizar lista** vuelve a consultar los archivos.
3. Presione **Abrir** (o **Ver** en los de solo lectura): el contenido aparece en **Contenido del archivo**. La tecla Tab inserta una tabulación; Shift+Tab sale del editor.
4. Haga los cambios y presione **Guardar** (ver la sección siguiente). **Descartar cambios** vuelve al contenido original; **Cerrar** cierra el editor.
5. Si cambia de sección o cierra la pestaña con cambios sin guardar, posMe o el navegador le avisan.
Restricciones: la sección solo aparece a un usuario con rol administrador del sistema; el administrador de la compañía no la ve.
Advertencia: estos archivos contienen los datos de conexión del sistema; no comparta su contenido. Un cambio equivocado puede dejar posMe sin funcionar: modifíquelos solo si sabe lo que hace o con ayuda de soporte.
Ver también: Guardar un archivo de configuración: respaldo y restauración automática; Despliegue remoto: editar la configuración (app/Config).

## Guardar un archivo de configuración: respaldo y restauración automática
Ruta: Menú > SEGURIDAD > CONFIGURACIONES > sección **File System**.
1. Abra el archivo y haga los cambios.
2. Si el archivo es **Crítico**, marque la casilla **Entiendo que un error en este archivo puede dejar caído el sistema**; sin ella **Guardar** no se habilita. Debe marcarla cada vez que guarde.
3. Presione **Guardar**. posMe revisa primero que el archivo no tenga errores de sintaxis; si los tiene, no lo guarda y muestra el error.
4. Antes de escribir, posMe guarda un respaldo del archivo original en la carpeta writable/posme_agent/files_backup/ y muestra la ruta del respaldo en el resultado.
5. Después de guardar, el sistema se comprueba solo; si deja de responder, posMe restaura el archivo original automáticamente y se lo informa.
Notas: si el archivo cambió desde que usted lo abrió (otra persona o proceso lo modificó), posMe no lo guarda y le pide volver a abrirlo. Los archivos de solo lectura no se pueden guardar desde aquí. Se conserva el fin de línea original del archivo.
Restricciones: solo para un usuario con rol administrador del sistema.
Ver también: Ver y editar los archivos de configuración del sistema.

## Cambiar los logos de reportes y tickets (sección Logos)
Ruta: Menú > SEGURIDAD > CONFIGURACIONES > sección **Logos**.
posMe usa 4 logos fijos: **logo-micro-finanza.png** y **logo-micro-finanza.jpg** (pantallas y reportes) y **direct-ticket-logo-micro-finanza.png** y **direct-ticket-logo-micro-finanza.jpg** (tickets).
1. Entre a SEGURIDAD > CONFIGURACIONES y presione la tarjeta **Logos**.
2. Cada logo muestra su nombre y la imagen **Actual**.
3. En **Nueva imagen PNG o JPG (máx. 1 MB)** elija la imagen; aparece su vista previa. **Quitar** la retira. Adjunte solo los logos que desea reemplazar; posMe convierte cada imagen al formato del nombre (.png o .jpg).
4. Si adjuntó exactamente una imagen puede marcar **Usar el mismo logo para los 4**.
5. Presione **Enviar logos**. Se muestra el resultado de cada archivo y los avisos, por ejemplo si el logo de ticket es muy ancho para una impresora de 80 mm o si los tickets leen el logo desde otra carpeta.
Notas: antes de reemplazar un logo se guarda un respaldo del anterior.
Restricciones: disponible para el administrador del sistema y el administrador de la compañía.
Ver también: Abrir la configuración de la empresa (SEGURIDAD > CONFIGURACIONES); Despliegue remoto: cargar los logos.

## Limpiar la base de datos para empezar de cero (sección Reset)
Ruta: Menú > SEGURIDAD > CONFIGURACIONES > sección **Reset**.
Borra los datos de trabajo de la base de datos actual (reset, borrar todo, dejar el sistema en blanco). Ejecuta el archivo script_start_clear_base.sql.
1. Entre a SEGURIDAD > CONFIGURACIONES y presione la tarjeta **Reset**.
2. En el bloque **Limpiar la base de datos** escriba RESET en **Escriba RESET para confirmar**. El botón **Ejecutar reset** se habilita solo si escribe RESET exactamente.
3. Presione **Ejecutar reset** y acepte la confirmación.
4. Antes de borrar, posMe guarda un respaldo completo de la base de datos en la carpeta writable/posme_deploy/reset_backup/ (archivo con el nombre de la base de datos y la fecha). Si el respaldo falla, no se borra nada.
5. Al terminar muestra cuántas sentencias se ejecutaron y la ruta del respaldo, y cierra la sesión automáticamente: vuelva a entrar.
Qué se borra: contabilidad, créditos, clientes (salvo los clientes base), transacciones, productos e inventario agregados, bitácoras y notificaciones.
Notas: si una sentencia falla, el proceso se detiene e indica cuál; las anteriores ya quedaron aplicadas. Para recuperar los datos hay que restaurar el respaldo.
Advertencia: esta acción no se puede deshacer desde la pantalla.
Restricciones: la tarjeta y la sección **Reset** solo aparecen a un usuario con rol administrador del sistema.
Ver también: Renombrar la carpeta del sistema (sección Reset).

## Renombrar la carpeta del sistema (sección Reset)
Ruta: Menú > SEGURIDAD > CONFIGURACIONES > sección **Reset**.
Cambia el nombre de la carpeta de esta instalación de posMe y, con él, la dirección con la que se entra al sistema.
1. Entre a SEGURIDAD > CONFIGURACIONES y presione la tarjeta **Reset**. En el bloque **Renombrar la carpeta del sistema** se ven la **Carpeta actual** y el valor de APP_COMERCE_NAME.
2. Escriba el nombre en **Nombre nuevo de la carpeta** (solo letras, números, - y _, hasta 60 caracteres).
3. Presione **Renombrar carpeta** y acepte la confirmación.
4. posMe revisa que no exista ya una carpeta con ese nombre, guarda un respaldo de Constants.php, cambia APP_COMERCE_NAME en app/Config/Constants.php al nombre nuevo y renombra la carpeta principal. La sesión se cierra.
5. Si sale bien, muestra la nueva dirección (http://servidor/<nombre nuevo>/) y el enlace **Entrar de nuevo**.
Restricciones: solo para un usuario con rol administrador del sistema.
Ver también: Después de renombrar la carpeta del sistema: rutas y Alias de Apache.

## Después de renombrar la carpeta del sistema: rutas y Alias de Apache
Ruta: Menú > SEGURIDAD > CONFIGURACIONES > sección **Reset** y sección **File System**.
1. Las rutas PATH_FILE_OF_APP, PATH_FILE_OF_APP_ROOT, PATH_FILE_OF_APP_SYSTEM, PATH_FILE_OF_UPLOAD_WRITE y APP_URL_RESOURCE_CSS_JS de Constants.php no se cambian solas. La pantalla lista las que siguen con el nombre anterior: corríjalas a mano en la sección **File System** (archivo Constants.php).
2. Si la instalación usa un Alias de Apache (archivo httpd-xampp.conf), actualice el Alias con el nombre nuevo y reinicie Apache.
Si no se pudo renombrar: cuando algún programa tiene archivos abiertos en la carpeta (editor, consola, git), Windows no deja renombrarla. posMe muestra el error y restaura Constants.php; igual debe volver a entrar, porque la sesión se cerró. Cierre esos programas e intente de nuevo.
Ver también: Ver y editar los archivos de configuración del sistema (sección File System); Guardar un archivo de configuración: respaldo y restauración automática.

## Crear un rol
Ruta: Menú > SEGURIDAD > ROLES.
Un rol es un perfil de permisos (por ejemplo CAJERO, VENDEDOR, CONTADOR) que se asigna a los usuarios.
1. Presione **Nuevo**. Se abre **Nuevo rol**.
2. En **Datos del rol** escriba el **Nombre** (obligatorio) y la **Descripción**.
3. **Url por defecto**: pantalla que se abre al iniciar sesión (por ejemplo core_dashboards/index).
4. **Tipo de app**: déjelo en el valor indicado por soporte (normalmente default).
5. **Administrador de compañía**: elija **No** o **Sí** (solo aparece si su propio rol es administrador o administrador de compañía; ver la sección siguiente).
6. Defina los **Permisos por pantalla** y las **Autorizaciones** (ver las secciones siguientes).
7. Presione **Guardar**.
Para modificar un rol, ábralo en la lista, cambie lo necesario y presione **Guardar**. El **Tipo de app** se conserva tal como está guardado.
Notas: los cambios en el menú se ven cuando el usuario vuelve a iniciar sesión.

## Marcar un rol como administrador de compañía
Ruta: Menú > SEGURIDAD > ROLES > **Nuevo** o abrir el rol.
El campo **Administrador de compañía** identifica a los roles que administran la empresa. posMe lo usa en otras funciones del sistema para reconocer a esos administradores; por ejemplo, solo ellos pueden compartir consultas del Constructor de Reportes **Para todos los usuarios**.
1. En **Datos del rol** busque **Administrador de compañía**.
2. Elija **Sí** para marcar el rol como administrador de compañía, o **No** para quitarlo.
3. Presione **Guardar**.
Restricciones: el campo solo lo ve y lo puede cambiar un usuario cuyo propio rol sea administrador o administrador de compañía. Si otro usuario edita el rol, el valor que ya tenía se conserva.
Notas: marcar un rol como administrador de compañía no le da acceso a pantallas; el acceso se sigue definiendo en **Permisos por pantalla**.
Ver también: Crear un rol; Permisos por pantalla de un rol; Compartir una consulta de reporte con todos los usuarios.

## Permisos por pantalla de un rol (ver, crear, editar, eliminar)
Ruta: Menú > SEGURIDAD > ROLES > abrir el rol.
1. En **Permisos por pantalla** active el interruptor de cada pantalla a la que el rol tendrá acceso. Use **Buscar pantalla…** para encontrarla y **Solo con acceso** para ver solo las que ya tienen acceso.
2. Para cada pantalla elija el nivel de **Ver**, **Crear**, **Editar** y **Eliminar**:
   - **Ninguno**: no puede hacerlo.
   - **Todos**: sobre todos los registros.
   - **Sucursal**: solo registros de su sucursal.
   - **Propios**: solo los registros que creó el mismo usuario.
3. Botones rápidos sobre las pantallas visibles: **Acceso total**, **Solo ver** y **Quitar todo**. También hay botones por módulo.
4. Presione **Guardar** y pida a los usuarios del rol cerrar sesión y volver a entrar.
Notas: los niveles y el acceso se guardan exactamente como los eligió y se muestran igual al volver a abrir el rol, aunque tenga cientos de pantallas. Los permisos de pantallas que no aparecen en la lista (por ejemplo, módulos que su empresa no tiene) se conservan al guardar. Si el rol es administrador tiene acceso a todo y estos permisos no se aplican. Si edita su propio rol y le quita el acceso a ROLES, perderá acceso a esa pantalla.

## Autorizaciones de un rol
Ruta: Menú > SEGURIDAD > ROLES > abrir el rol > **Autorizaciones**.
Las autorizaciones son permisos especiales que no dependen de una pantalla (por ejemplo ADMINISTRADOR, CAJERO, CONTADOR, o autorizaciones de usuario interno o externo de taller). Según la configuración de la empresa, habilitan acciones como aprobar documentos o ver información restringida.
1. Abra el rol y vaya a **Autorizaciones**.
2. Marque las que correspondan (**Marcar todas** / **Ninguna** para marcar o desmarcar todo).
3. Presione **Guardar**.
<!-- REVISAR: describir que habilita cada autorizacion en cada empresa -->

## Dar acceso al asistente Jordania (Asistente IA)
Ruta: Menú > SEGURIDAD > ROLES > abrir el rol.
1. En **Permisos por pantalla** busque **Asistente IA** y active el acceso.
2. Presione **Guardar**.
3. Los usuarios del rol deben cerrar sesión y volver a entrar; verán el botón del asistente en la pantalla.
Notas: además del permiso, la empresa debe tener habilitado el asistente (lo configura soporte de posMe).

## Sucursales
Ruta: Menú > SEGURIDAD > SUCURSAL.
1. Para crear una sucursal presione **Nuevo**. Se abre **Nueva sucursal**.
2. En **Datos de la sucursal** escriba el **Nombre** y la **Dirección**.
3. Presione **Guardar**.
Para modificarla, ábrala en la lista, cambie los datos y presione **Guardar**; para darla de baja presione **Eliminar**.
Después asigne la sucursal a los usuarios en SEGURIDAD > USUARIOS (campo **Sucursal**).

## Notificaciones y recordatorios (CONFIG. NOTI)
Ruta: Menú > SEGURIDAD > CONFIG. NOTI.
Permite configurar recordatorios periódicos que posMe muestra o envía a los usuarios.
1. Presione **Nuevo**. Se abre **Nueva notificacion**.
2. En **Datos de la notificacion** complete **Titulo**, **Tag** (tipo de notificación), **Periodo** y **Dias**, y el **Estado**.
3. Marque **Temporal** si es una notificación de una sola vez.
4. Escriba la **Descripcion** y el **Mensaje** que verá el usuario.
5. Presione **Guardar**.
Para que un usuario reciba la notificación, asígnela en SEGURIDAD > USUARIOS > pestaña **Notificaciones**.
Notas: al guardar la notificación no se envía ningún WhatsApp de confirmación.
Ver también: Programar una tarea o visita en el calendario.
<!-- REVISAR: significado exacto de Periodo/Dias, Temporal y Desde archivo -->

## Ver quién entró: sesiones y actividad de un usuario (LOG SESSION)
Ruta: Menú > SEGURIDAD > LOG SESSION.
1. En **Usuario** elija el usuario y presione **Consultar**.
2. posMe muestra:
   - **Total Transacciones** registradas por el usuario y **Transacciones por Tipo** (facturas, abonos, etc.).
   - **Últimas 5 Sesiones** con **IP**, **Plataforma** (navegador/dispositivo), **Último Movimiento** y **Detalle**.
Útil para revisar quién entró al sistema, desde dónde y cuánto trabajo ha registrado.

## Actualizar (uso de soporte)
Ruta: Menú > SEGURIDAD > ACTUALIZAR.
Opción técnica para que el equipo de soporte de posMe aplique actualizaciones al sistema. No la use salvo que soporte se lo indique.
Ver también: Actualizar posMe desde el servidor central: qué es y quién puede usarlo.

## Actualizar posMe desde el servidor central: qué es y quién puede usarlo
Ruta: Administración del sistema > Actualización desde el servidor posMe. No aparece en el menú: se abre escribiendo core_upgrade/byPop3 después de la dirección de posMe.
<!-- REVISAR: confirmar si la opción del menú SEGURIDAD > ACTUALIZAR abre esta pantalla (no se encontró la entrada del menú en los scripts SQL) -->
La pantalla **Actualización desde el servidor posMe** trae la versión publicada en el servidor central de posMe y la aplica sobre esta instalación: archivos de la aplicación, estructura de la base de datos y datos de configuración. El origen por defecto es https://posme.net/v4posme/public/public y se muestra arriba, en **Origen**.
Antes de cambiar nada se genera un respaldo completo de la base de datos y de los archivos que se reemplazan, para poder **revertir** si algo falla.
La pantalla muestra, en orden: **Objetivo**, **Versiones** (versión local y la del servidor; botón **Volver a consultar**), **Tipo de instalación**, **Componentes que se actualizan**, **Estructura de la base de datos**, **Datos de configuración**, **Pasos del proceso**, **Advertencias** y **Conexión con el servidor**. A la derecha están **Comprobaciones** e **Iniciar actualización**.
Arriba hay dos pestañas: **Actualización** (todo lo anterior) y **Respaldo de base de datos**.
Restricciones: solo la pueden abrir usuarios con rol administrador. Solo se permite una actualización a la vez.
Ver también: Actualizar posMe desde el servidor central: configurar la conexión; Actualizar posMe desde el servidor central: iniciar la actualización; Actualizar posMe desde el servidor central: elegir qué sincronizar; Respaldo de base de datos: qué es y cómo abrirlo.

## Actualizar posMe desde el servidor central: configurar la conexión
Ruta: Administración del sistema > Actualización desde el servidor posMe (core_upgrade/byPop3), tarjeta **Conexión con el servidor**.
1. En **URL del servidor de origen** escriba la dirección del servidor central (por defecto https://posme.net/v4posme/public/public). Debe empezar con https:// (o http:// solo si el servidor central lo permite).
2. En **ID de instalación** escriba el identificador de esta instalación.
3. En **Clave** escriba la clave de la instalación. El **ID de instalación** y la **Clave** los entrega el administrador del servidor central.
4. Presione **Guardar conexión**.
Notas: la clave se guarda cifrada y solo se muestra enmascarada. Si deja la **Clave** vacía al guardar, se conserva la que ya estaba guardada. Si la URL o el ID faltan, la pantalla avisa: "Escriba la URL del servidor de origen." o "Escriba el ID de instalación.".
Ver también: Actualizar posMe desde el servidor central: preparar el servidor central (administrador).

## Actualizar posMe desde el servidor central: modo Local o Nube (qué se actualiza)
Ruta: Administración del sistema > Actualización desde el servidor posMe (core_upgrade/byPop3), tarjeta **Tipo de instalación**.
posMe detecta solo el **Modo** ("Detectado automáticamente: Local" o "Nube"). Si no es correcto, cámbielo en la lista: se vuelve a consultar el servidor con el modo elegido.
- **Local (equipo del cliente: app, vendor y public)**: syncApp.zip actualiza app/ (incluidos app/Config/Constants.php y App.php si vienen en el zip), syncVendor.zip actualiza vendor/ y syncPublic.zip actualiza public/ (sin tocar los logos ni los archivos de la compañía).
- **Nube (hosting: vendor y app/Config)**: syncVendor.zip actualiza vendor/ y syncConfig.zip actualiza app/Config/ (sin tocar Constants.php ni App.php). En la nube, el código de app/ se sigue actualizando con el Despliegue remoto (core_merge/deploy).
La tarjeta **Componentes que se actualizan** muestra cada paquete, su **Destino** y lo que **Nunca se sobrescribe**.
Si en el servidor falta alguno de los zip del modo elegido, esa parte no se sincroniza y la actualización continúa: el paquete aparece en gris con "No se sincroniza (no está en el servidor)" y en **Comprobaciones** con un guion (–) y "No está publicado: no se sincroniza".
Notas: solo se actualizan los archivos que vienen dentro de cada zip; nada se elimina. Siempre se protegen: .env, writable/, system/, logos y archivos de la compañía, public/.htaccess y public/index.php. En la nube también se conservan app/Config/Constants.php y App.php; en instalación local sí se actualizan. La estructura de la base de datos nunca elimina tablas ni columnas. Los datos de su empresa no cambian y los parámetros de la empresa conservan sus valores (solo se agregan los nuevos).

## Actualizar posMe desde el servidor central: iniciar la actualización
Ruta: Administración del sistema > Actualización desde el servidor posMe (core_upgrade/byPop3).
1. Avise a los usuarios: mientras dure la actualización nadie podrá operar en posMe.
2. Revise **Versiones**, **Componentes que se actualizan**, **Advertencias** y **Comprobaciones** (permisos de escritura, espacio, PHP y base de datos). Si cambió algo, presione **Volver a consultar**.
3. En **Qué sincronizar** deje marcado lo que quiere actualizar: **Archivos (sync*.zip)**, **Estructura de la base de datos** y **Datos de configuración** (vienen todas marcadas; al menos una). El respaldo y los scripts de parámetros se hacen siempre.
4. Si la versión local ya es igual a la del servidor, aparece **Forzar aunque esté al día**: márquelo solo si quiere volver a aplicar la misma versión.
5. En **Escriba ACTUALIZAR para confirmar** escriba ACTUALIZAR en mayúsculas.
6. Presione **Actualizar posMe**. En la ventana **Iniciar actualización** revise el modo y las versiones y presione **Iniciar**.
7. Siga el avance en **Avance general**, **Etapas** y **Bitácora**. No cierre la pestaña ni apague el equipo.
8. Al terminar aparece "posMe se actualizó correctamente". Presione **Recargar posMe**.
Restricciones: el botón **Actualizar posMe** queda desactivado mientras haya avisos en la lista bajo la confirmación (por ejemplo "No se puede continuar: revise los componentes y las comprobaciones.").
Notas: con **Copiar** de la **Bitácora** puede copiar el registro para enviarlo a soporte.
Ver también: Actualizar posMe desde el servidor central: elegir qué sincronizar; Actualizar posMe desde el servidor central: etapas, revisar cambios y cancelar.

## Actualizar posMe desde el servidor central: elegir qué sincronizar
Ruta: Administración del sistema > Actualización desde el servidor posMe (core_upgrade/byPop3), tarjeta **Iniciar actualización**, bloque **Qué sincronizar**.
3 casillas combinables, todas marcadas por defecto:
- **Archivos (sync*.zip)**: descarga y reemplaza los archivos publicados. Sin marcar no se descarga nada (etapa 4: "Omitida: archivos sin marcar").
  Debajo aparece una casilla por paquete del modo (local: syncApp.zip, syncVendor.zip, syncPublic.zip; nube: syncVendor.zip, syncConfig.zip). Marque solo los que quiera actualizar: los 3, dos o uno. Un paquete no publicado en el servidor sale deshabilitado.
- **Estructura de la base de datos**: tablas, campos, índices, vistas, procedimientos, funciones y triggers. Sin marcar no se compara ni aplica.
- **Datos de configuración**: catálogos, menús, parámetros y tablas de configuración. Sin marcar no se sincronizan.
1. Desmarque lo que no quiera actualizar. Cada cambio vuelve a consultar el servidor y recalcula las **Comprobaciones**.
2. Si desmarcó algo aparece el aviso amarillo "Actualización parcial: se omite ...".
3. Escriba ACTUALIZAR, presione **Actualizar posMe** e **Iniciar**. En la etapa 5 lo desmarcado dice "Omitida (casilla sin marcar)".
Siempre se respalda completa la base de datos (etapa 3) y al final se ejecutan los scripts de parámetros (001_default.sql y el de su compañía), como indica el aviso azul **Siempre al final**. Por eso **Revertir** siempre ofrece restaurar la base de datos.
Restricciones: marque al menos una de las 3 casillas ("Marque al menos una parte para sincronizar."); la del script previo no cuenta. Con **Archivos** marcado, marque al menos un paquete ("Marque al menos un paquete de archivos o desmarque Archivos").
Notas: un zip no publicado no es error: sale en gris "No se sincroniza (no está en el servidor)". Un paquete publicado pero sin marcar sale en gris "No se sincroniza (paquete sin marcar)", se nombra en el aviso "Actualización parcial: se omite ..." y deja la actualización como parcial. Una actualización parcial queda registrada como parcial: la siguiente a la misma versión no pide **Forzar aunque esté al día**.
Ver también: Actualizar posMe desde el servidor central: ejecutar el script previo 002_pre_deployment.sql.

## Actualizar posMe desde el servidor central: ejecutar el script previo 002_pre_deployment.sql
Ruta: Administración del sistema > Actualización desde el servidor posMe (core_upgrade/byPop3), bloque **Qué sincronizar**, casilla **Ejecutar 002_pre_deployment.sql**.
Ejecuta en su base de datos un script preparado en el servidor central antes de comparar y sincronizar.
1. Marque **Ejecutar 002_pre_deployment.sql** (viene desmarcada). Si está disponible, dice "Publicado en el servidor (tamaño)...".
2. Deje marcada al menos una de las otras partes (archivos, estructura o datos): el script previo no cuenta como parte.
3. Escriba ACTUALIZAR y presione **Actualizar posMe**. La ventana **Iniciar actualización** avisa que el script se ejecuta después del respaldo y antes de que pueda revisar el plan de cambios.
4. Presione **Iniciar**. El script corre en la etapa 5: después del respaldo completo (etapa 3) y de la descarga (etapa 4), antes de la comparación y de sincronizar estructura, datos y archivos.
Qué ejecuta: todas sus sentencias, una por una y sin transacción: INSERT, UPDATE, DELETE, SELECT, cambios de estructura (agregar campos, quitar índices, cambiar el motor de una tabla) y crear, modificar o eliminar triggers, procedimientos y funciones.
Restricciones: la casilla sale deshabilitada con "No está publicado en el servidor" o "El servidor no informa (versión anterior)". Las rutinas y triggers deben escribirse entre DELIMITER $$ ... $$ y DELIMITER ; al final; si no, se rechaza el script antes de ejecutar nada y se indica la línea ("Línea N: use DELIMITER $$ para rutinas y triggers").
Notas: el script siempre lo envía el servidor central (su carpeta public/resource/file_sql/clientes); no se usa la copia de su equipo.
Ver también: Actualizar posMe desde el servidor central: resultado y errores del script previo 002_pre_deployment.sql.

## Actualizar posMe desde el servidor central: resultado y errores del script previo 002_pre_deployment.sql
Ruta: Administración del sistema > Actualización desde el servidor posMe (core_upgrade/byPop3), tarjeta **Script previo 002_pre_deployment.sql** (aparece en la etapa 5, antes de **Revise los cambios antes de aplicarlos**).
1. Revise el resumen: **Estado**, **Sentencias**, **Ejecutadas**, **Con resultado**, **Filas afectadas** y **Tiempo**.
2. Abra cada sentencia para ver su tipo, el SQL y las filas afectadas o el error.
3. Los SELECT muestran una tabla con los nombres de los campos y las filas; los valores vacíos salen como NULL en cursiva. Se muestran hasta 200 filas por resultado; si hay más aparece "Se muestran las primeras N de M filas.".
4. Cada sentencia queda también en la **Bitácora** (OK o ERROR, número y línea).
Si una sentencia falla: se detiene ahí ("Falló la sentencia #N."), lo ejecutado antes ya quedó aplicado, la etapa 5 queda en error y aparece **Revertir**. Lo que hizo el script solo se deshace marcando **Restaurar también la base de datos completa** al revertir; la pantalla lo recuerda.
Si cancela en el plan con **Cancelar sin aplicar**, lo aplicado por el script tampoco se deshace: restaure la base de datos completa desde la pestaña "Respaldo de base de datos".
Notas: si el servidor no tiene el archivo ("El servidor no tiene publicado el script previo: se continúa sin ejecutarlo.") o es de una versión anterior, la actualización continúa sin él. Un archivo vacío da 0 sentencias y la actualización continúa.

## Actualizar posMe desde el servidor central: etapas, revisar cambios y cancelar
Ruta: Administración del sistema > Actualización desde el servidor posMe (core_upgrade/byPop3), tarjeta **Etapas**.
La actualización recorre 8 etapas, cada una con su estado y **Ver detalle**:
1. **Validando conexión con el servidor**: firma, versión publicada y paquetes.
2. **Verificando instalación local**: permisos, espacio en disco, PHP y base de datos.
3. **Generando respaldo de base de datos**: copia completa antes de cambiar nada.
4. **Descargando archivos del servidor**: por bloques, verificando su huella (SHA-256).
5. **Comparando estructuras de base de datos**: si marcó **Ejecutar 002_pre_deployment.sql**, primero ejecuta ese script; luego calcula qué cambia y se pausa en **Revise los cambios antes de aplicarlos**.
6. **Aplicando modificaciones**: estructura, datos de configuración y archivos, en ese orden.
7. **Validando archivos y componentes**: confirma que lo aplicado coincide con lo descargado.
8. **Finalizando actualización**: registra la nueva versión y desactiva el modo mantenimiento.
En la pausa de la etapa 5 revise archivos, estructura y datos. Los cambios de estructura con riesgo de pérdida de datos quedan desmarcados; use **Marcar todos** o **Solo sin riesgo**, o **Ver SQL** para ver cada cambio. Luego:
- **Continuar con la aplicación** y en la ventana **Aplicar los cambios** presione **Continuar**.
- **Cancelar sin aplicar** y luego **Cancelar actualización**: no se aplica ningún cambio y se desactiva el modo mantenimiento.
Notas: lo desmarcado en **Qué sincronizar** sale como omitido (etapa 4 o plan de la etapa 5). El respaldo (etapa 3) y los scripts de parámetros van siempre.
Ver también: Actualizar posMe desde el servidor central: elegir qué sincronizar.

## Actualizar posMe desde el servidor central: modo mantenimiento
Ruta: Administración del sistema > Actualización desde el servidor posMe (core_upgrade/byPop3).
Al iniciar la actualización se activa el modo mantenimiento. Mientras dura, los demás usuarios ven la página **posMe en mantenimiento** con el aviso "El sistema se está actualizando. Intente de nuevo en unos minutos." y no pueden operar (solo siguen disponibles el inicio y el cierre de sesión).
El modo mantenimiento se libera solo:
- al terminar la actualización (correcta, con error o cancelada en la etapa 5), o
- a las 2 horas sin avance (cada etapa renueva ese plazo).
Si al abrir la pantalla aparece "Ya hay un modo mantenimiento activo. Puede haber otra actualización en curso.", espere a que termine antes de iniciar otra.
Notas: haga la actualización fuera del horario de trabajo.

## Actualizar posMe desde el servidor central: revertir la actualización
Ruta: Administración del sistema > Actualización desde el servidor posMe (core_upgrade/byPop3), tarjeta **Avance general**.
Si una etapa falla, aparece "Falló en la etapa N" y el botón **Revertir**.
1. Presione **Revertir**.
2. En la ventana **Revertir la actualización** se restauran los archivos y los datos de configuración que había antes de la actualización.
3. Marque **Restaurar también la base de datos completa (borra lo registrado después del respaldo)** solo si la estructura o los datos quedaron dañados. Si no lo marca, la base de datos se conserva.
4. Presione **Revertir** y espere el aviso "Se restauró la instalación anterior.".
5. Presione **Recargar posMe**.
Notas: si la reversión falla aparece "No se pudo revertir" y puede intentarlo de nuevo. Si falló al iniciar (antes de cambiar nada), solo aparece **Volver**. El respaldo completo de la base de datos se hace siempre, aun en una actualización parcial; por eso siempre aparece **Restaurar también la base de datos completa**. Si se ejecutó 002_pre_deployment.sql, sus cambios solo se deshacen marcando esa casilla; la pantalla lo recuerda.

## Actualizar posMe desde el servidor central: preparar el servidor central (administrador)
Solo para el administrador del servidor central de posMe (no para el cliente).
1. En el servidor central cree el archivo writable/posme_upgrade_server/server_config.php. Ejemplo con valores ficticios:
    return [
        'enabled'   => true,
        'allowHttp' => false,
        'phpMin'    => '7.4',
        'clients'   => [
            'cliente_ejemplo' => ['secret' => 'CLAVE-DE-64-CARACTERES-O-MAS', 'companyKey' => 'nombre_script_cliente', 'enabled' => true, 'label' => 'Cliente de ejemplo'],
        ],
    ];
   - **enabled**: activa el servidor central. **allowHttp**: permitir http (solo pruebas).
   - **clients**: una entrada por **ID de instalación**, con **secret** (la **Clave**, de al menos 64 caracteres), **companyKey** (nombre del script del cliente en public/resource/file_sql/clientes, sin .sql), **enabled** y **label**.
2. Suba a mano a writable/posme_upgrade_server/packages/ solo los paquetes que quiera sincronizar: syncApp.zip, syncVendor.zip, syncPublic.zip y/o syncConfig.zip. Ninguno es obligatorio: el que falte simplemente no se sincroniza.
3. Opcional: version.txt en esa carpeta, con la versión en la línea 1 y la fecha en la línea 2.
4. Entregue a cada cliente su **ID de instalación** y su **Clave** por un medio seguro.
Restricciones: el servidor central solo acepta HTTPS (salvo allowHttp).

## Actualizar posMe desde el servidor central: advertencias
Ruta: Administración del sistema > Actualización desde el servidor posMe (core_upgrade/byPop3).
- Haga la actualización fuera del horario de trabajo y avise a los usuarios: el modo mantenimiento impide operar.
- Aunque la etapa 3 respalda siempre la base de datos (también en una actualización parcial), tenga un respaldo propio reciente.
- Si desmarca **Estructura de la base de datos**, los scripts de parámetros pueden fallar si usan campos o tablas nuevos; en ese caso vuelva a ejecutar con esa casilla marcada.
- **Ejecutar 002_pre_deployment.sql** corre antes de que pueda revisar el plan y sin transacción: lo que aplique solo se deshace restaurando la base de datos completa.
- Si falta en el servidor alguno de los zip, esa parte no se actualiza: confirme en **Componentes que se actualizan** qué se va a sincronizar.
- En modo Nube, syncConfig.zip reemplaza los archivos de app/Config que traiga, incluidos Database.php y Filters.php. Revise su contenido antes de publicarlo.
- Los archivos obsoletos no se borran: solo se actualizan o crean los que vienen en los zip.
- Si aparece "Sesión o token vencido (HTTP 403). Recargue la página.", recargue la pantalla y vuelva a consultar.
Ver también: Actualizar posMe desde el servidor central: revertir la actualización; Actualizar posMe desde el servidor central: elegir qué sincronizar.

## Respaldo de base de datos: qué es y cómo abrirlo
Ruta: Administración del sistema > Actualización desde el servidor posMe (core_upgrade/byPop3), pestaña **Respaldo de base de datos**.
1. Abra la pantalla escribiendo core_upgrade/byPop3 después de la dirección de posMe.
2. Presione la pestaña **Respaldo de base de datos**. También puede abrirla directo agregando #respaldo al final de la dirección (core_upgrade/byPop3#respaldo).
Desde esta pestaña puede generar una copia completa de la base de datos (sacar un backup), descargarla, subir una copia hecha en esta u otra instalación y restaurar (recuperar) la base de datos con una de ellas.
La pestaña muestra: **Respaldos guardados**, **Bitácora** (registro de lo realizado), **Generar respaldo**, **Subir respaldo** y **Antes de restaurar**.
Restricciones: solo usuarios con rol administrador. No se puede generar un respaldo ni restaurar mientras haya una actualización, un despliegue o una restauración en curso.
Ver también: Respaldo de base de datos: generar un respaldo; Respaldo de base de datos: restaurar la base de datos.

## Respaldo de base de datos: ver los respaldos guardados
Ruta: Administración del sistema > Actualización desde el servidor posMe (core_upgrade/byPop3), pestaña **Respaldo de base de datos**, tarjeta **Respaldos guardados**.
La tabla muestra cada respaldo con:
- **Fecha**: debajo, la descripción, el nombre del archivo y el usuario que lo hizo.
- **Origen**: **Manual** (generado en esta pestaña), **Subido** (archivo .zip subido) o **Actualización** (generado por la pestaña **Actualización** antes de actualizar; se conservan los dos últimos).
- **Base de datos**, **Tablas**, **Filas** y **Tamaño**.
- **Estado**: **Verificado**, **Sin verificar** o **Incompleto**.
- Botones **Descargar**, **Restaurar** y **Eliminar** (el de eliminar solo en los de origen Manual o Subido).
Debajo se muestra el espacio libre en disco. Presione **Actualizar lista** para volver a consultar.
Para eliminar un respaldo presione **Eliminar** en su fila y confirme en la ventana **Eliminar respaldo**. Esta acción no se puede deshacer.
Notas: si no hay ninguno aparece "Aún no hay respaldos guardados. Genere uno o suba un archivo .zip.".

## Respaldo de base de datos: generar un respaldo
Ruta: Administración del sistema > Actualización desde el servidor posMe (core_upgrade/byPop3), pestaña **Respaldo de base de datos**, tarjeta **Generar respaldo**.
1. En **Descripción (opcional)** escriba una nota para reconocerlo, por ejemplo "antes del cierre de mes" (máximo 120 caracteres).
2. Presione **Generar respaldo ahora**.
3. Siga el avance en la barra (tablas, filas y MB copiados). No cierre la pestaña.
4. Al terminar, el respaldo se verifica (huella SHA-256 y conteo de filas) y aparece en **Respaldos guardados** con origen **Manual**.
Notas: es una copia íntegra de la base de datos: estructura de tablas, datos, vistas, funciones, procedimientos y triggers. Se guarda en el servidor, en la carpeta writable/posme_upgrade/db_backups. El sistema sigue disponible mientras se genera; para una copia exacta, evite registrar operaciones en ese momento.
Ver también: Respaldo de base de datos: descargar un respaldo.

## Respaldo de base de datos: descargar un respaldo
Ruta: Administración del sistema > Actualización desde el servidor posMe (core_upgrade/byPop3), pestaña **Respaldo de base de datos**, tarjeta **Respaldos guardados**.
1. Busque el respaldo en la lista.
2. Presione **Descargar** en su fila.
3. posMe arma un archivo .zip con el nombre posme_bd_<base>_<número> y lo descarga en su equipo.
Notas: el botón **Descargar** solo aparece en los respaldos completos. Guarde el .zip en un lugar seguro (otro disco o la nube); con él puede restaurar en esta u otra instalación usando **Subir respaldo**.
Ver también: Respaldo de base de datos: subir un respaldo.

## Respaldo de base de datos: subir un respaldo
Ruta: Administración del sistema > Actualización desde el servidor posMe (core_upgrade/byPop3), pestaña **Respaldo de base de datos**, tarjeta **Subir respaldo**.
1. En **Archivo .zip** seleccione un .zip descargado desde esta pantalla (de esta u otra instalación de posMe).
2. Presione **Subir respaldo**.
3. Espere: el archivo se sube por bloques con barra de avance y luego se extrae y se verifica.
4. Al terminar queda en **Respaldos guardados** con origen **Subido**, listo para restaurarlo.
Restricciones: máximo 2 GB por archivo y se necesita espacio libre suficiente en el disco del servidor. Si el .zip no es un respaldo de posMe o está dañado, se rechaza.
Ver también: Respaldo de base de datos: restaurar la base de datos.

## Respaldo de base de datos: restaurar la base de datos
Ruta: Administración del sistema > Actualización desde el servidor posMe (core_upgrade/byPop3), pestaña **Respaldo de base de datos**, tarjeta **Respaldos guardados**.
1. Recomendado: antes de restaurar, genere un respaldo de la base actual con **Generar respaldo ahora**.
2. Avise a los usuarios: durante la restauración nadie podrá operar.
3. Presione **Restaurar** en la fila del respaldo (solo aparece en los respaldos completos y verificados).
4. En la ventana **Restaurar base de datos** lea el aviso y escriba RESTAURAR en mayúsculas en **Escriba RESTAURAR para confirmar**.
5. Presione **Restaurar**. Siga el avance y no cierre la pestaña.
6. Al terminar aparece "Base de datos restaurada." Presione **Recargar posMe**.
Advertencias (tarjeta **Antes de restaurar**): restaurar reemplaza toda la base de datos por el respaldo y se pierde todo lo registrado después de esa fecha. Mientras dura se activa el modo mantenimiento y nadie puede operar en el sistema.
Notas: si no escribe RESTAURAR correctamente aparece "Confirmación incorrecta" y no se restaura nada.
Ver también: Respaldo de base de datos: restauración pendiente (continuar o cancelar).

## Respaldo de base de datos: restauración pendiente (continuar o cancelar)
Ruta: Administración del sistema > Actualización desde el servidor posMe (core_upgrade/byPop3), pestaña **Respaldo de base de datos**, tarjeta **Restauración pendiente**.
Si la restauración falla o se interrumpe (por ejemplo, se cerró la pestaña), aparece "La restauración no terminó." y la tarjeta **Restauración pendiente** con el último error. Elija:
- **Continuar restauración**: retoma desde donde quedó. Al terminar se desactiva el modo mantenimiento.
- **Cancelar y salir de mantenimiento**: detiene la restauración y libera el sistema. La base de datos puede quedar incompleta; en ese caso restaure de nuevo un respaldo completo.
Notas: mientras la restauración esté pendiente el sistema sigue en modo mantenimiento. Si el error persiste, revise la **Bitácora** y comuníquese con soporte.

## Despliegue remoto: qué es y quién puede usarlo (administración del sistema)
Ruta: Administración del sistema > Despliegue remoto. No aparece en el menú: se abre escribiendo core_merge/deploy después de la dirección de posMe.
La pantalla **Sincronización de instalación remota** actualiza la instalación de posMe de un cliente (VPS u hosting compartido) desde la instalación local de posMe. Sincroniza tres partes que se eligen por separado:
- **Archivos de la aplicación** (paquete ZIP).
- **Estructura de la base de datos** (tablas, columnas, índices, restricciones, vistas, funciones, procedimientos y triggers).
- **Datos de configuración** (tablas de configuración y scripts de parámetros).
La pantalla tiene tres pestañas: **Sincronización** (lo anterior), **Limpieza de servidor** (liberar espacio) y **Configuración y logos** (editar los archivos de app/Config y cargar los logos de la compañía en el servidor del cliente).
Restricciones: es una herramienta técnica solo para el administrador de posMe, no para el usuario del negocio. Requiere un usuario con rol administrador y que la instalación local tenga habilitada la consola (constante DEPLOY_CONSOLE_ENABLED de la configuración local). En las instalaciones de los clientes está apagada. Solo se permite un despliegue a la vez por compañía.
Ver también: Despliegue remoto: preparar la consola y el agente (primera vez); Despliegue remoto: errores frecuentes; Despliegue remoto: editar la configuración (app/Config); Despliegue remoto: cargar los logos.

## Despliegue remoto: preparar la consola y el agente (primera vez)
Ruta: Administración del sistema > Despliegue remoto (core_merge/deploy).
Una sola vez en la instalación local:
1. Cree la tabla tb_deploy_target en la base de datos local (su definición está en public/resource/file_kiro_instruction/posme_bd_structure.sql).
2. Habilite la consola con la constante DEPLOY_CONSOLE_ENABLED de la configuración local.
Por cada cliente:
3. Elija la compañía, complete la **Conexión remota** y presione **Guardar conexión**.
4. En la pestaña **Agente** presione **Generar secreto**. El secreto se muestra **una sola vez**: cópielo antes de cerrar la ventana. Si genera otro, el agente del cliente deja de aceptar la consola hasta que se instale el nuevo.
5. Instale el agente en el servidor del cliente de una de estas formas:
   - Con **Instalar agente por SFTP/FTP** y luego **Instalar**: sube writable/posme_agent/agent_config.php (con el secreto) y su protección. Marque **Subir también el código del agente** si el cliente aún no lo tiene.
   - A mano: cree en el servidor el archivo writable/posme_agent/agent_config.php con el contenido que muestra la ventana del secreto.
6. Presione **Probar conexiones** para confirmar que el agente responde.
Ver también: Despliegue remoto: elegir la compañía y configurar la conexión.

## Despliegue remoto: elegir la compañía y configurar la conexión
Ruta: Administración del sistema > Despliegue remoto (core_merge/deploy).
1. En **Compañía a sincronizar** elija la compañía. La lista sale de los scripts de public/resource/file_sql/clientes, uno por compañía (no aparecen 001_default, 002_pre_deployment ni los scripts -custom-php). La base de datos esperada se toma de la cabecera /*BD: ... */ del script.
2. En **Conexión remota** complete las pestañas:
   - **Agente**: **URL de la instalación remota** (la misma con la que se abre posMe en el navegador; debe usar HTTPS) y el secreto del agente.
   - **SFTP / FTP**: **Protocolo** (**SFTP (recomendado)**, **FTPS (FTP con TLS)**, **FTP sin cifrado** o **No usar**), **Servidor**, **Puerto**, **Usuario**, **Contraseña**, **Directorio raíz remoto** y **Directorio de la aplicación**.
   - **MySQL directo**: en **Ejecución de estructura y datos** deje **Por el agente (recomendado, la BD no se expone)**; use **MySQL directo** solo en un VPS con el puerto abierto.
3. Presione **Guardar conexión**.
4. Presione **Probar conexiones**: muestra el agente, la base esperada contra la real, extensiones, permisos de escritura, espacio libre, despliegues en curso, FTP y MySQL directo.
Notas: las contraseñas se guardan cifradas y nunca se vuelven a mostrar; déjelas vacías para conservar las guardadas. Si el servidor responde con una base de datos distinta a la esperada, el despliegue se bloquea.

## Despliegue remoto: subir y validar el paquete ZIP (actualizar archivos)
Ruta: Administración del sistema > Despliegue remoto (core_merge/deploy).
1. En **Paquete de actualización (ZIP)** elija el **Archivo ZIP con la carpeta app/**. La carpeta app/ puede venir dentro de una carpeta raíz.
2. Presione **Validar paquete**. Si no quiere armar el ZIP a mano, presione **Comprimir en ZIP la carpeta app/**: el sistema comprime la carpeta app/ de este equipo (solo Routes.php, Services.php y las carpetas autorizadas) y la valida en un solo clic, sin adjuntar archivo.
3. Revise el resultado: cuántos archivos se actualizan, se conservan, se ignoran y se rechazan, los errores de sintaxis PHP y el SHA-256 del paquete.
4. En **Opciones de sincronización** marque **Actualizar archivos de la aplicación**: envía el paquete validado, lo verifica, respalda los archivos que se reemplazan y actualiza solo los autorizados.
Solo se actualizan app/Config/Routes.php, app/Config/Services.php y las carpetas app/Controllers, Models, Libraries, Helpers y Views. Se conservan en el cliente app/Config (salvo Routes.php y Services.php), .env, writable, vendor y public (incluidos js y css).
Restricciones: si hay errores de sintaxis PHP no se puede desplegar. Los archivos con rutas peligrosas se rechazan.
Notas: las tres opciones (archivos, estructura y datos) son casillas independientes; puede marcar solo las que necesite.

## Despliegue remoto: sincronizar la estructura de la base de datos
Ruta: Administración del sistema > Despliegue remoto (core_merge/deploy).
1. En **Opciones de sincronización** marque **Sincronizar estructura de la base de datos**.
2. Presione **Analizar diferencias**. Se muestra la lista de cambios, cada uno con su casilla; los cambios de riesgo quedan desmarcados.
3. Revise el SQL de cada cambio y deje marcados solo los que quiera aplicar.
Notas: nunca elimina tablas ni columnas del destino; los objetos que solo existen en la instalación del cliente no se eliminan. Si la estructura remota ya coincide con la local, se indica que no hay cambios. Al ejecutar, los cambios se aplican en lotes y se detienen en el primer error.
Ver también: Despliegue remoto: ejecutar la sincronización, ver el avance y revertir.

## Despliegue remoto: sincronizar los datos de configuración
Ruta: Administración del sistema > Despliegue remoto (core_merge/deploy).
1. Marque **Sincronizar datos de configuración**.
2. Elija el **Modo** de cada tabla (tablas de los perfiles Navicat 01 y 03):
   - **Completa**: inserta, actualiza y elimina.
   - **Insertar y actualizar**: no elimina.
   - **Solo insertar**: modo por defecto de tb_counter; los contadores nuevos nacen en 0.
   - **No sincronizar**: la tabla no se toca.
3. Botones rápidos: **Todas: completa**, **Todas: sin eliminar** y **Restablecer perfiles**.
4. Marque **Ejecutar scripts de parámetros** para ejecutar 001_default.sql y luego el script de la compañía seleccionada.
5. Presione **Analizar datos**: muestra por tabla las filas a insertar, actualizar y eliminar, y advierte si los scripts tienen sentencias UPDATE sin WHERE.
Orden: tablas, luego 001_default y luego el script de la compañía, todo en una transacción: si algo falla, se revierte todo.
Nota: en tb_company_parameter el modo **Completa** inserta, actualiza y elimina parámetros, pero nunca cambia el valor personalizado (customValue) de la instalación destino. En tb_company inserta, actualiza y elimina, pero nunca cambia el tipo (type) ni el sabor (flavorID) del destino.

## Despliegue remoto: ejecutar la sincronización, ver el avance y revertir
Ruta: Administración del sistema > Despliegue remoto (core_merge/deploy).
1. Revise el **Resumen de operaciones**: lista lo que se hará y lo que falta.
2. Marque **Revisé los cambios**.
3. Presione **Ejecutar sincronización**, escriba el nombre de la compañía para confirmar y presione **Aceptar**. Si el nombre no coincide no se ejecuta nada.
4. En **Ejecución** siga las 8 etapas, con su estado, la barra de progreso y el registro:
   - **Validación de conexiones** y **Preparación del paquete**.
   - **Transferencia**: por bloques, verificados con hash.
   - **Descompresión y verificación**.
   - **Actualización de archivos**: con respaldo de lo reemplazado.
   - **Estructura de BD**: en lotes; se detiene en el primer error.
   - **Datos de configuración** y **Verificación final**.
5. Presione **Informe** para descargar el registro del despliegue.
Para deshacer: **Revertir archivos** o **Revertir datos** restauran el respaldo tomado en ese despliegue.
Restricciones: solo un despliegue a la vez por compañía.

## Despliegue remoto: errores frecuentes
Ruta: Administración del sistema > Despliegue remoto (core_merge/deploy).
- **Firma inválida: el secreto del agente no coincide**: el secreto guardado en la consola no es el mismo del agente (por ejemplo, se generó uno nuevo y no se reinstaló). Genere el secreto e instale de nuevo el agente con **Instalar agente por SFTP/FTP**, o copie al servidor el agent_config.php que se muestra al generarlo.
- **Firma vencida: la hora del servidor remoto difiere N segundos**: el reloj del servidor del cliente o el de la consola está desfasado más de 5 minutos. Corrija la hora del equipo que esté mal.
- **Firma inválida o vencida** (agentes de versiones anteriores): cualquiera de los dos casos de arriba. Actualice el agente para ver la causa exacta.
- **El agente solo acepta HTTPS**: la URL de la instalación remota debe empezar con https://.
- **Agente no habilitado**: falta el archivo writable/posme_agent/agent_config.php en el servidor del cliente. Instálelo con **Instalar agente por SFTP/FTP** o créelo a mano.
- **La base remota no coincide**: el servidor respondió con una base de datos distinta a la de la cabecera /*BD: ... */ del script de la compañía. Revise la compañía elegida; el despliegue queda bloqueado.
- **Ya hay otro despliegue en curso**: espere a que termine; el candado caduca solo a las 2 horas.
Ver también: Despliegue remoto: preparar la consola y el agente (primera vez).

## Despliegue remoto: limpieza de servidor (liberar espacio e inodos)
Ruta: Administración del sistema > Despliegue remoto (core_merge/deploy) > pestaña **Limpieza de servidor** (entre **Sincronización** y **Configuración y logos**).
1. En **Agente que hará la limpieza** elija la **Compañía con conexión guardada** (con el agente instalado y actualizado). Su agente revisa la carpeta donde está instalado y limpia las instalaciones posMe vecinas del mismo hosting. Para otro hosting, elija una compañía de ese hosting.
2. En **Qué limpiar** deje marcado lo que desea limpiar (todo viene marcado): **Logs**, **Caché**, **Debugbar**, **Uploads**, **Sesiones** (todas: los usuarios deberán volver a iniciar sesión), **Despliegues del agente** (respaldos, staging y log; esos despliegues ya no se podrán revertir) y **Archivos de compañía** (vacía las carpetas component_* de cada compañía: se pierden imágenes, adjuntos, reportes y respaldos .sql; no se puede revertir).
3. Presione **Analizar** (no borra nada). En **Instalaciones del hosting** verá los MB y archivos de cada categoría por instalación; los valores con + son parciales por tiempo. Marque una, varias o todas; las que dicen **despliegue en curso** no se pueden marcar.
4. En **Confirmar limpieza** escriba LIMPIAR, presione **Limpiar** y confírmelo en la ventana.
5. En **Avance** siga la limpieza instalación por instalación; si una tiene muchos archivos sigue por tramos sola. Al terminar presione **Analizar** para ver el espacio actual.
Notas: nunca se borran el código, .env, app/Config, la base de datos, agent_config.php ni los index.html/.htaccess de protección. Reemplaza a la antigua URL core_merge/merge_of_posme_merge_to_posme_initialize/2, que sigue existiendo.
Ver también: Despliegue remoto: errores frecuentes.

## Despliegue remoto: editar la configuración (app/Config)
Ruta: Administración del sistema > Despliegue remoto (core_merge/deploy) > pestaña **Configuración y logos**.
1. En **Compañía con conexión guardada** elija la compañía. Si no tiene conexión, configúrela en **Sincronización**.
2. En **Archivos de configuración (app/Config)** aparecen los archivos .php de app/Config del servidor (no las subcarpetas). Routes.php y Services.php son de **solo lectura** (se actualizan con Sincronización). Constants, Database, App, Autoload y Filters están marcados como **crítico**.
3. Presione **Abrir** (o **Ver**) en el archivo y edítelo en **Contenido del archivo**. Si hay **Cambios sin guardar**, se pide confirmar antes de cambiar de archivo, de compañía o salir.
4. Presione **Guardar** y confirme. **Descartar y recargar** vuelve al contenido del servidor.
Al guardar: se valida la sintaxis PHP (si hay error no se envía y se indica la línea); se respalda el archivo en writable/posme_agent/files_backup/<fecha>/ del servidor (se conservan los 20 últimos) y se comprueba que el sistema remoto siga respondiendo. Si no responde, se restaura el original por FTP/SFTP (sus cambios quedan en el editor). Se conservan los saltos de línea originales.
Restricciones: si el archivo cambió en el servidor desde que lo abrió, se rechaza: vuelva a abrirlo. Si la compañía no tiene FTP/SFTP y el archivo es crítico, escriba GUARDAR SIN RESPALDO para confirmar: no habrá restauración automática; se restaura a mano desde el respaldo.
Notas: requiere agente 1.1.0 o superior; si es anterior aparece un aviso. Actualícelo en **Sincronización** con **Instalar agente por SFTP/FTP** marcando **Subir también el código del agente** (también sube el Routes.php local).
Ver también: Despliegue remoto: cargar los logos.

## Despliegue remoto: cargar los logos
Ruta: Administración del sistema > Despliegue remoto (core_merge/deploy) > pestaña **Configuración y logos** > **Logos de la compañía**.
1. Elija la compañía en **Compañía con conexión guardada**.
2. Adjunte la imagen solo en las casillas que desea reemplazar: logo-micro-finanza.png, logo-micro-finanza.jpg, direct-ticket-logo-micro-finanza.png y direct-ticket-logo-micro-finanza.jpg (carpeta public/resource/img/logos del servidor). Verá una vista previa; **Quitar** la descarta.
3. Si adjuntó exactamente una imagen, puede marcar **Usar esta misma imagen para los 4 nombres**.
4. Presione **Enviar logos**. El resultado muestra cada archivo como guardado o error, con su tamaño y medidas.
Restricciones: PNG o JPG de hasta 1 MB y hasta 4000 x 4000 px. Solo se envían las imágenes adjuntadas.
Notas: el sistema convierte cada imagen al formato del nombre (.png o .jpg; al pasar de PNG a JPG usa fondo blanco) y respalda el logo anterior. Avisa si el logo direct-ticket mide más de 576 px de ancho (impresora térmica) y si la ruta de archivos configurada en el servidor del cliente apunta a otra carpeta (los PDF no tomarían el logo). El logo nuevo puede tardar en verse por la caché del navegador.
Ver también: Despliegue remoto: editar la configuración (app/Config).

## Parámetros de la empresa
Los parámetros controlan el comportamiento de posMe por empresa (por ejemplo, orden de aplicación de abonos, lista de precios por defecto, formato de impresión).
Los parámetros contables se editan en CONTABILIDAD > PARAMETROS. El administrador puede ver todos los parámetros y registrar un valor personalizado en SEGURIDAD > CONFIGURACIONES, sección **Parámetros**; el **Valor** que usa la empresa lo configura el equipo de soporte de posMe.
CXC_PAGARE_CURRENCY (moneda del pagaré): LOCAL presenta todo en córdobas, DOLARIZAR todo en dólares y RESPETAR usa la moneda y los montos de la factura. La conversión usa la tasa de cambio de la factura. Sin configurar, sale en dólares. Aplica al pagaré local, con proveedor y de producto; no a los contratos personalizados por cliente.
Google Calendar de las órdenes de taller: APP_GOOGLE_CLENDAR_ENABLE (true la activa), GOOGLE_CALENDAR_ID, GOOGLE_CALENDAR_SERVICE_EMAIL y GOOGLE_CALENDAR_PRIVATE_KEY; opcionales GOOGLE_CALENDAR_TIMEZONE (por defecto America/Managua) y GOOGLE_CALENDAR_DURATION_MINUTES (duración de cada evento, por defecto 60 minutos).
Ver también: Configurar los parámetros contables y las secciones "Parámetros de la empresa:" Campañas de WhatsApp; Proveedor de WhatsApp (Evolution, Meta Cloud API o LiveConnect); Agente de IA de WhatsApp; Descuento en factura; Devolución de productos; Autorización de ingreso y correos automáticos; Membresías de gimnasio; Recordatorios de WhatsApp de membresías; Relojes biométricos; Horas de los colaboradores.
<!-- REVISAR: el valor personalizado de SEGURIDAD > CONFIGURACIONES todavia no cambia el Valor de la empresa -->

## Parámetros de la empresa: Campañas de WhatsApp
Ruta: los configura el equipo de soporte de posMe. Afectan la pantalla CXC > CAMPAÑAS WHATSAPP.
- CXC_ADVERTISING_ENABLED: true permite enviar campañas; cualquier otro valor solo deja preparar y revisar (vista previa).
- CXC_ADVERTISING_MAX_MESSAGE: máximo de mensajes por campaña (por defecto 1000). El archivo Excel acepta hasta 1.5 veces este valor.
- CXC_ADVERTISING_COST_META_MESSAGE: costo estimado en USD por mensaje con Meta Cloud API (por defecto 0.023).
- CXC_ADVERTISING_COST_EVOLUTION_FIXED: costo estimado en USD fijo por campaña con Evolution API (por defecto 10).
- CXC_ADVERTISING_FREE_MESSAGES: mensajes que se pueden enviar sin pagar (por defecto 10). Las campañas que lo superan y tienen costo se pagan con Pagadito; los envíos de prueba no se cobran.
- CXC_ADVERTISING_ALLOW_WITHOUT_PAYMENT: true permite a la empresa enviar campañas sin pagar.
- WHATSAP_META_WABA_ID: cuenta de WhatsApp Business en Meta; sin él no se cargan las plantillas aprobadas (se escriben a mano).
- CXC_ADVERTISING_CRONJOB_API_KEY: API key de cron-job.org. Sin ella no se levanta el envío automático (cron job), no se envían campañas ni se levantan los jobs de COBRANZA > CRON.
- WAHTSAP_URL_ENVIO_MENSAJE, WHATSAP_TOCKEN y WHATSAP_URL_REQUEST_SESSION: URL, llave e instancia de Evolution API (pestaña **Conexión y envío**; al conectar, la instancia toma el prefijo de la compañía).
Variables del mensaje: {{nombre}}, {{direccion}}, {{saldo}}, {{montoPagar}}, {{fechaPago}} y {{mora}} vienen configuradas. Para agregar otra, soporte registra una variable de campaña (tabla tb_advertising_variable) con la vista y el campo de donde sale el dato; aparece sola en **Variables del cliente**.
Ver también: Campañas de WhatsApp: enviar promociones o recordatorios de cobro masivos a clientes; Parámetros de la empresa: Proveedor de WhatsApp (Evolution, Meta Cloud API o LiveConnect).

## Parámetros de la empresa: Proveedor de WhatsApp (Evolution, Meta Cloud API o LiveConnect)
Ruta: los configura el equipo de soporte de posMe.
posMe envía WhatsApp solo por tres proveedores: Evolution API, Meta Cloud API y LiveConnect. Ya no se usan Ultramsg, Waapi, Wapi2, Z-API, Whaticket ni PosMeConnect.
- WHATSAPP_PROVIDER: proveedor de la empresa. Valores: evolution, meta o liveconnect. Con valor, todos los avisos automáticos y las campañas de la empresa salen por ese proveedor (las campañas con plantilla de Meta siempre usan Meta).
- WHATSAPP_PROVIDER vacío (regla automática): compañías GlobalPro → LiveConnect; si está activo WHATSAPP_SEND_METACLOUD → Meta Cloud API; si no → Evolution API.
- RABBITMQ_QUEUE_WHATSAPP: habilita las colas de WhatsApp de la empresa (vacío o 0 = deshabilitadas). Hay dos colas: notificaciones (avisos automáticos) y campañas; las notificaciones se envían primero. Con las colas deshabilitadas los avisos automáticos no se envían.
- WHATSAP_CURRENT_PROPIETARY_COMMERSE: número del dueño del comercio; recibe los avisos sin destinatario (reporte diario y monitor de caja).
Notas: los mensajes de la pantalla de conversaciones, el agente de IA, el carnet en PDF, las encuestas, los pedidos, el registro de usuario y la eliminación de citas se envían al momento por Evolution API, sin pasar por la cola.
Ver también: Avisos automáticos por WhatsApp: cuándo llegan (cola de envío); Parámetros de la empresa: Campañas de WhatsApp.

## Parámetros de la empresa: Agente de IA de WhatsApp
Ruta: los configura el equipo de soporte de posMe. Afectan al agente de IA que contesta a los clientes por WhatsApp.
Agente de IA de WhatsApp: WHATSAPP_AI_AGENT_ENABLE (true lo activa); WHATSAPP_AI_AGENT_CONTINUE_AFTER_HANDOFF (true: la IA sigue contestando tras derivar mientras ningún colaborador escriba); WHATSAPP_AI_AGENT_HANDOFF_MESSAGE (mensaje al derivar; vacío, la IA redacta el suyo); WHATSAPP_AI_AGENT_STAGE_ATTENDED_ID (etapa "atendida por IA"); WHATSAPP_AI_AGENT_DEBOUNCE_SECONDS (segundos de espera antes de responder, por defecto 3); WHATSAPP_AI_AGENT_MAX_TURNS (máximo de respuestas de la IA antes de pasar a una persona, por defecto 15); WHATSAPP_AI_AGENT_HISTORY_MESSAGES (mensajes anteriores que lee la IA, por defecto 12); WHATSAPP_AI_AGENT_EMPLOYEE_ENTITYID (colaborador "Asistente IA", nunca recibe asignaciones). WHATSAPP_AI_AGENT_SALES_DOC_URL (URL del documento de ventas: precios, planes, combos y promociones; puede ser un Google Docs, una hoja de Google Sheets, una página web o un archivo .md/.txt; los de Google deben compartirse como "cualquier persona con el enlace: lector"; vacío, la IA no da precios y deriva a un asesor; la IA lo vuelve a leer cada 30 minutos). El texto y las intenciones del agente por tipo de negocio los configura soporte.
Ver también: Agente de IA de WhatsApp: qué hace y cuándo pasa la conversación a una persona; Agente de IA de WhatsApp: qué no responde y de dónde saca los precios, planes y combos.

## Parámetros de la empresa: Descuento en factura
Ruta: los configura el equipo de soporte de posMe. Afectan la pantalla FACTURACION > FACTURAR.
- INVOICE_BILLING_DISCOUNT_BY_ITEM ("DESCUENTO POR PRODUCTO EN FACTURA"): true activa la sección **Descuento del producto** en la ventana Información del producto, el descuento global en el resumen y el cálculo del IVA sobre el precio con descuento; false (o sin configurar) deja la pantalla como siempre.
- INVOICE_BILLING_DISCOUNT_PASSWORD ("CLAVE AUTORIZACION DE DESCUENTO EN FACTURA"): clave que se pide en la ventana **Autorizar descuento**. Si está vacío, no se pide clave.
Ver también: Aplicar un descuento en una factura (por producto o global); Autorizar un descuento en una factura con clave.

## Parámetros de la empresa: Devolución de productos
Ruta: los configura el equipo de soporte de posMe. Afectan la pantalla FACTURACION > REMPLAZO (devolución de productos).
- INVOICE_REPLACEMENT_MAX_DAYS: días máximos entre la fecha de la factura y la fecha de la devolución. Por defecto 5 (si no está configurado o no es un número).
- INVOICE_REPLACEMENT_VALIDATE_STOCK: ya no cambia el funcionamiento. Se usaba cuando la pantalla era de sustitución, para exigir existencias del producto que se entregaba; la devolución solo hace entrar productos al inventario.
Ver también: Devolver productos facturados (Devolución); Reglas y validaciones de la devolución de productos.

## Parámetros de la empresa: Autorización de ingreso y correos automáticos
Ruta: los configura el equipo de soporte de posMe. Afectan la pantalla de inicio de sesión y los correos que envía posMe.
- CORE_AUTHENTICATE_BY_EMAIL: true exige que un administrador autorice por correo cada ingreso a posMe (pantalla **Esperando autorización**); false deja el ingreso como siempre. No piden autorización el usuario superadmin ni los propios autorizadores, salvo que soporte configure la empresa para que todos los usuarios, incluido el administrador, pidan autorización.
- CORE_LOGIN_AUTHORIZATION_EMAIL: correos que reciben las solicitudes de ingreso, separados por coma o punto y coma. Si está vacío, el correo llega a los usuarios administradores de la compañía que tengan correo; si no hay ninguno, el ingreso muestra un error y pide contactar al administrador.
- CORE_LOGIN_AUTHORIZATION_MINUTES: minutos que tiene el administrador para responder antes de que venza la solicitud (por defecto 15). Al vencer, el usuario debe volver a ingresar.
- RABBITMQ_QUEUE_EMAIL: "1" envía los correos automáticos (reportes diarios, avisos de cita, transferencias, vencimientos) por cola de envío; "0" o vacío los envía al momento.
Ver también: Ingresar con autorización del administrador (Esperando autorización); Autorizar o rechazar el ingreso de un usuario (correo del administrador).

## Parámetros de la empresa: Membresías de gimnasio
Ruta: los configura el equipo de soporte de posMe. Afectan las pantallas CAJA > ASISTENCIA y CAJA > MEMBRESIAS.
- BOX_ATTENDANCE_SOURCE: de dónde sale la solvencia en la asistencia. AMORTIZATION (por defecto) usa el crédito del cliente, como siempre; MEMBERSHIP usa las membresías y genera la factura de crédito cuando le toca pago.
- GYM_MEMBERSHIP_ITEM_DIARIO, GYM_MEMBERSHIP_ITEM_SEMANAL, GYM_MEMBERSHIP_ITEM_QUINCENAL, GYM_MEMBERSHIP_ITEM_MENSUAL y GYM_MEMBERSHIP_ITEM_ANUAL: código del producto (servicio) que se factura por cada tipo de membresía; su precio es el monto sugerido.
- GYM_MEMBERSHIP_CAUSAL_CREDIT: tipo (causal) de la factura de crédito que genera la asistencia.
- GYM_MEMBERSHIP_DAYS_GRACE: días de gracia que se suman al vencimiento de esa factura (por defecto 0: vence el mismo día).
- GYM_MEMBERSHIP_DENY_ENTRY_IN_MORA: true bloquea la asistencia si el pagador tiene facturas vencidas; false (por defecto) solo muestra el aviso.
Requisito: el pagador necesita una línea de crédito con saldo disponible.
Ver también: Registrar una membresía de gimnasio (nueva membresía); Factura de crédito de la membresía al registrar la asistencia; Parámetros de la empresa: Recordatorios de WhatsApp de membresías.

## Parámetros de la empresa: Recordatorios de WhatsApp de membresías
Ruta: los configura el equipo de soporte de posMe. Valor por defecto entre paréntesis.
- GYM_MEMBERSHIP_REMINDER_ENABLED: true activa los recordatorios (false).
- GYM_MEMBERSHIP_REMINDER_DAYS_BEFORE: días antes del vencimiento en que se avisa (1).
- GYM_MEMBERSHIP_REMINDER_EXPIRED_MAX_DAYS: hasta cuántos días después de vencida se sigue avisando (7).
- GYM_MEMBERSHIP_REMINDER_OVERDUE_ENABLED: avisar las facturas de membresía con saldo vencido (true).
- GYM_MEMBERSHIP_REMINDER_OVERDUE_EVERY_DAYS: cada cuántos días se repite el aviso de saldo (3).
- GYM_MEMBERSHIP_REMINDER_MAX_PER_PERIOD: máximo de recordatorios por membresía en un mismo período pagado (2).
- GYM_MEMBERSHIP_REMINDER_MAX_PER_RUN: máximo de mensajes por ejecución (50).
- GYM_MEMBERSHIP_REMINDER_TO: a quién se envía: PAYER pagador, BENEFICIARY beneficiario o BOTH ambos (PAYER).
- GYM_MEMBERSHIP_REMINDER_PHONE_FIELD: campo del cliente con el teléfono de WhatsApp: phoneNumber o identification (phoneNumber).
- GYM_MEMBERSHIP_REMINDER_WEEKDAYS: días de envío, 1 = lunes ... 7 = domingo (1,2,3,4,5,6).
- GYM_MEMBERSHIP_REMINDER_META_TEMPLATE: nombre de la plantilla aprobada en Meta Cloud API; vacío envía el texto de la plantilla de posMe (vacío).
- GYM_MEMBERSHIP_REMINDER_DRY_RUN: true calcula a quién se enviaría sin enviar (false).
Requisito: la asistencia debe usar membresías (BOX_ATTENDANCE_SOURCE = MEMBERSHIP).
Ver también: Recordatorios de WhatsApp de membresías de gimnasio: qué avisan y a quién.

## Parámetros de la empresa: Relojes biométricos
Ruta: los configura el equipo de soporte de posMe. Afectan la pantalla RELOJES BIOMETRICOS y la asistencia de colaboradores. Valor por defecto entre paréntesis.
- RRHH_IACLOCK_ENABLED: true permite que los relojes se conecten a posMe (false).
- RRHH_IACLOCK_AUTO_REGISTER: true registra solo, como Pendiente, todo reloj nuevo que se conecte (true).
- RRHH_IACLOCK_CREATE_ASISTENCIA: true crea la asistencia por cada marca procesada (true).
- RRHH_IACLOCK_USER_ID y RRHH_IACLOCK_ROLE_ID: usuario y rol de sistema con que se crean las asistencias (usuario administrador y su rol).
- RRHH_IACLOCK_STATUS_ID: estado inicial de la asistencia creada (vacío: el estado inicial del flujo).
- RRHH_IACLOCK_TIMEZONE: zona horaria que se indica al reloj si este no envía la suya (-6).
- RRHH_IACLOCK_DELAY y RRHH_IACLOCK_ERROR_DELAY: segundos entre consultas del reloj y de espera tras un error (10 y 30).
- RRHH_IACLOCK_DUPLICATE_SECONDS: segundos en que una segunda marca del mismo tipo de la misma persona cuenta como Duplicada (60).
- RRHH_IACLOCK_FUTURE_MINUTES: minutos que una marca puede venir adelantada respecto a la hora del servidor; las marcas más adelantadas o con fecha anterior a 2010 (reloj sin hora) quedan en Error y no crean asistencia (10).
- RRHH_IACLOCK_PROXY_IPS: IPs, separadas por coma, de los reenviadores de confianza por los que llegan los relojes (por ejemplo el subdominio de relojes); con ellas posMe muestra la IP real del reloj (vacío).
- RRHH_IACLOCK_MAX_COMMANDS: comandos que se entregan al reloj en cada consulta (20).
- RRHH_IACLOCK_REPLICATE_FP: true copia las huellas nuevas a los demás relojes autorizados de la empresa (true).
Requisito del servidor: la ruta /iclock/ de la raíz del dominio (subdominio dedicado) debe llegar a posMe.
Ver también: Conectar un reloj biométrico; Huellas de los colaboradores en los relojes biométricos.

## Parámetros de la empresa: Horas de los colaboradores
Ruta: los configura el equipo de soporte de posMe. Afectan la pantalla PLANILLA > HORAS. Valor por defecto entre paréntesis.
- RRHH_HORAS_COMPENSAR_TIEMPO: true (también 1, si o yes) hace que la llegada tarde, el almuerzo largo y la salida temprana se repongan en la misma jornada con el almuerzo no tomado y con el tiempo trabajado después de la salida o antes de la entrada; lo usado deja de ser hora extra. Si el parámetro no existe en la empresa o tiene otro valor, no se compensa (false).
- RRHH_HORAS_MARGEN_JORNADA_MIN (240): minutos después del fin de un turno que pasa la medianoche en que las marcas todavía pertenecen a ese turno. Ejemplo: turno de 21:00 a 03:00 con 240 = las marcas hasta las 07:00 del día siguiente cuentan en el turno. Se acepta de 0 a 720; si no existe o no es un número se usa 240.
Tipos de permiso: en el catálogo de tipos de permiso, soporte indica por cada tipo la parte que se paga (1 = con goce, 0 = sin goce, 0.5 = la mitad) y si es de vacaciones (descuenta el saldo de vacaciones al aplicar el permiso). Sin esa configuración todos los tipos son con goce.
Ver también: Compensar la llegada tarde, el almuerzo largo o la salida temprana el mismo día; Turno nocturno y horario quebrado en el reporte de horas; Permiso con goce, sin goce y vacaciones (saldo de vacaciones).

## Soporte
Si no encuentra cómo hacer algo o hay un error en el sistema, contacte al equipo de soporte de posMe. <!-- REVISAR: telefono / correo de soporte -->
