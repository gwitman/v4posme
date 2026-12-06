				<!-- ./ page heading -->
				<script>				
					$(document).ready(function(){
						$('#txtStartOn').datepicker({format:"yyyy-mm-dd"});
						$('#txtStartOn').val(moment().format("YYYY-MM-DD"));						 						
						$("#txtStartOn").datepicker("update");						
						$('#txtEndOn').datepicker({format:"yyyy-mm-dd"});
						$('#txtEndOn').val(moment().format("YYYY-MM-DD"));		
						$("#txtEndOn").datepicker("update");
						
						
						//Seleccion de producto: ventana de busqueda paginada del catalogo (igual que otras pantallas)
						$(document).on("click","#btnSearchItem",function(){
							var url_redirect		= encodeURIComponent("__app_inventory_item__add__callback__fnObtenerListadoProductos__comando__pantalla_abierta_desde_la_compra");
							var url_request		= "<?php echo base_url(); ?>/core_view/showviewbynamepaginate/<?php echo $objComponentItem->componentID; ?>/onCompleteItem/SELECCIONAR_ITEM_PAGINATED/true/"+encodeURI('{\"providerID\"|\"0\",\"currencyID\"|\"-1\"}') + "/true/"+url_redirect+"/1/1/<?php echo $objParameterCantidadItemPoup; ?>";
							var objWindowSearchProduct				= window.open(url_request,"MsgWindow","width=900,height=450");
							objWindowSearchProduct.onCompleteItem 	= onCompleteItem;
						});

						$(document).on("click","#btnClearItem",function(){
							$("#txtItemID").val("");
							$("#txtItemName").val("");
						});

						$(document).on("click","#print-btn-report",function(){
							var warehouseID 			=	$("#txtWarehouseID").val();
							var startOn					=	$("#txtStartOn").val();	
							var endOn					=	$("#txtEndOn").val();	
							var itemID					=	$("#txtItemID").val();	
							if(!(warehouseID == "" || startOn == "" || endOn == "" || itemID == "" ) ){
								fnWaitOpen();
								window.location	= "<?php echo base_url(); ?>/app_inventory_report/movement_by_warehouse/viewReport/true/warehouseID/"+warehouseID+"/startOn/"+startOn+"/endOn/"+endOn+"/itemID/"+itemID;
							}
							else{
								fnShowNotification("Completar los Parametros","error");
							}
						});
					});					
					//Respuesta de la ventana de busqueda: [0][1] = itemID, [0][2] = codigo, [0][3] = nombre
					function onCompleteItem(objResponse){
						if(objResponse && objResponse.length > 0){
							$("#txtItemID").val(objResponse[0][1]);
							$("#txtItemName").val(objResponse[0][2]+" | "+objResponse[0][3]);
						}
					}
				</script>