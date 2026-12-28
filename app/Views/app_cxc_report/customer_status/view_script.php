				<!-- ./ page heading -->
				<script>				
					$(document).ready(function(){
						var varParameterCantidadItemPoup	= '<?php echo $objParameterCantidadItemPoup; ?>';
						
						//Buscar cliente. PC: ventana emergente; telefono: ventana interna
						$(document).on("click","#btnSearchCustomer",function(){
							var url_request = "<?php echo base_url(); ?>/core_view/showviewbynamepaginate/<?php echo $objComponentItem->componentID; ?>/onCompleteCustomer/SELECCIONAR_CLIENTES_ALL_PAGINATED/true/empty/false/not_redirect_when_empty/1/1/"+varParameterCantidadItemPoup+"/";
							pv2OpenSearch(url_request,"Buscar cliente","onCompleteCustomer",onCompleteCustomer,"width=900,height=450");
						});
						
						//El campo tambien abre la busqueda
						$(document).on("click","#txtCustomerDescription",function(){
							$("#btnSearchCustomer").trigger("click");
						});
						
						$(document).on("click","#btnClearCustomer",function(){
							$("#txtCustomerNumber").val("");
							$("#txtCustomerDescription").val("");
						});
						
						$(document).on("click","#print-btn-report",function(){
							var txtCustomerNumber	=	$("#txtCustomerNumber").val();	
			
							if(txtCustomerNumber != ""){
								fnWaitOpen();
								window.location	= "<?php echo base_url(); ?>/app_cxc_report/customer_status/"+
										"viewReport/true/customerNumber/"+encodeURIComponent(txtCustomerNumber);
							}
							else{
								fnShowNotification("Seleccione el cliente","error");
							}
						});
						
						//Fila elegida: 1 = entityID, 2 = codigo, 3 = nombre
						function onCompleteCustomer(objResponse){
							$("#txtCustomerNumber").val($.trim(objResponse[0][2]));
							$("#txtCustomerDescription").val(objResponse[0][2] + " / " + objResponse[0][3]);
						}
					});					
				</script>
