				<!-- ./ page heading -->
				<script>
					var varUseMobile = '<?php echo isset($useMobile) ? $useMobile : "0"; ?>';
					//Duracion de las notificaciones (global: la usan validateForm y fnCompleteGetCustomerCreditLine)
					var timerNotification 			= 15000;
					//Cliente por defecto de facturacion (INVOICE_BILLING_CLIENTDEFAULT), no valido para asistencia
					var varCustomerBillingDefaultID	= '<?php echo isset($customerBillingDefaultID) ? (int)$customerBillingDefaultID : 0; ?>';
				</script>
				<?php echo view('core_template/posme_v2_common'); ?>
				<script>		
					
					$(document).ready(function(){					
						 //Fecha nativa y combos nativos en telefono; barra inferior (una sola vez: enlazarla dos veces guardaria dos veces)
						 //Solo #txtDate lleva calendario: Proximo Pago y Vencimiento son de solo lectura
						 pv2InitDate("txtDate", false);						 
						 pv2MobileSelects("#txtStatusID,#txtPriorityID");
						 pv2BindMobileBar();
						 
						 
						 //$('#txtDetailReference2').datepicker({format:"yyyy-mm-dd"});						 
						 //$("#txtDetailReference2").datepicker("update");
						 //
						 //
						 //$('#txtDetailReference3').datepicker({format:"yyyy-mm-dd"});						 
						 //$("#txtDetailReference3").datepicker("update");
						 
						 
					
						//Regresar a la lista
						$(document).on("click","#btnBack",function(){
								fnWaitOpen();
						});
						$(document).on("click","#btnNuevoAndPrinterDirect",function()
						{
							fnWaitOpen();
							$.ajax({									
								cache       : false,
								dataType    : 'json',
								type        : 'POST',
								url  		: "<?php echo base_url(); ?>/app_box_attendance/viewRegisterFormatoPaginaTicketDirect80mm/companyID/<?php echo $objTransactionMaster->companyID;?>/transactionID/<?php echo $objTransactionMaster->transactionID;?>/transactionMasterID/<?php echo $objTransactionMaster->transactionMasterID;?>"
							});
							window.location.href = "<?php echo base_url(); ?>"+"/app_box_attendance/add";
							
						});
						
						
						
						
						//Evento Agregar el Usuario
						$(document).on("click","#btnAcept",function(){
								$( "#form-new-invoice" ).attr("method","POST");
								$( "#form-new-invoice" ).attr("action","<?php echo base_url(); ?>/app_box_attendance/save/edit");
								
								if(validateForm()){
									fnWaitOpen();
									$( "#form-new-invoice" ).submit();
								}
								
						});
						
						$(document).on("click","#btnPrinter",function(){
									fnWaitOpen();
									window.open("<?php echo base_url(); ?>"+"/app_box_attendance/viewRegisterFormatoPaginaTicket80mm"+"/companyID/<?php echo $objTransactionMaster->companyID;?>/transactionID/<?php echo $objTransactionMaster->transactionID;?>/transactionMasterID/<?php echo $objTransactionMaster->transactionMasterID;?>", '_blank');
									fnWaitClose();																	
						});
						
						
						$(document).on("click","#btnDelete",function(){							
							<?php if(isset($objInvoiceGenerated) && $objInvoiceGenerated){ ?>
							//Modo MEMBERSHIP: la asistencia genero una factura; al eliminarla el servidor anula la factura y restaura la membresia
							var mensajeEliminar = "Esta asistencia generó la factura de crédito #<?php echo htmlspecialchars((string)$objInvoiceGenerated->transactionNumber, ENT_QUOTES, 'UTF-8'); ?>. Al eliminarla se ANULARÁ esa factura y la membresía volverá a su pagado hasta anterior. Si la factura ya tiene abonos no se podrá eliminar. ¿Desea continuar?";
							<?php } else { ?>
							var mensajeEliminar = "Desea eliminar este Registro...";
							<?php } ?>
							fnShowConfirm("Confirmar..",mensajeEliminar,function(){
								fnWaitOpen();
								$.ajax({									
									cache       : false,
									dataType    : 'json',
									type        : 'POST',
									url  		: "<?php echo base_url(); ?>/app_box_attendance/delete",
									data 		: {companyID : <?php echo $objTransactionMaster->companyID;?>, transactionID : <?php echo $objTransactionMaster->transactionID;?>,transactionMasterID : <?php echo $objTransactionMaster->transactionMasterID; ?>  },
									success:function(data){
										console.info("complete delete success");
										fnWaitClose();
										if(data.error){
											fnShowNotification(data.message,"error");
										}
										else{
											window.location = "<?php echo base_url(); ?>/app_box_attendance/index";
										}
									},
									error:function(xhr,data){	
										console.info("complete delete error");									
										fnWaitClose();
										fnShowNotification("Error 505","error");
									}
								});
							});
						});
						
						$(document).on("click","#btnClickArchivo",function(){
							window.open("<?php echo base_url()."/core_elfinder/index/componentID/".$objComponentShare->componentID."/componentItemID/".$objTransactionMaster->transactionMasterID; ?>","blanck");
						});
						
						
						$(document).on("click","#btnClearCustomer",function(){
									$("#txtCustomerID").val("");
									$("#txtCustomerDescription").val("");
									fnAtvSetHeroState("is-empty","Sin cliente asignado");
						});
						
						
						$(document).on("click","#btnSearchCustomer",function(){
							var url_request = "<?php echo base_url(); ?>/core_view/showviewbyname/<?php echo $objComponentCustomer->componentID; ?>/onCompleteCustomer/SELECCIONAR_CLIENTES_BILLING/true/empty/false/not_redirect_when_empty";
							//Ventana emergente en PC, ventana interna en telefono
							pv2OpenSearch(url_request,"Buscar cliente","onCompleteCustomer",onCompleteCustomer,"width=900,height=450");
						});		
		
		
					});
					
					
					function onCompleteCustomer(objResponse){
						
						console.info("CALL onCompleteCustomer");
					
						var entityID = objResponse[0][1];
						$("#txtCustomerID").val(objResponse[0][1]);
						$("#txtCustomerDescription").val(objResponse[0][2] + " " + objResponse[0][3] + " / " + objResponse[0][4]);	
						
						
						$.ajax({									
							cache       : false,
							dataType    : 'json',
							type        : 'POST',
							url  		: "<?php echo base_url(); ?>/app_invoice_api/getLineByCustomer",
							data 		: {entityID : $("#txtCustomerID").val()  },
							success		: fnCompleteGetCustomerCreditLine,
							error:function(xhr,data){	
								console.info("complete data error");													
								fnShowNotification("Error 505","error");
							}
						});			
						
						
					}
					
					function fnCompleteGetCustomerCreditLine (data)
					{
						
						console.info("complete success data credit line");														
						data = data.objCustomerCreditAmoritizationAll;
						
						if(data == null)
						{
							 $("#txtCustomerID").val("0");
							 $("#txtCustomerDescription").val("Error");
							 fnShowNotification("Cliente sin membresia","error",timerNotification);
							 return;
						}
						
						if(data.length == 0)
						{
							 $("#txtCustomerID").val("0");
							 $("#txtCustomerDescription").val("Error");
							 fnShowNotification("Cliente sin membresia","error",timerNotification);
							 return;
						}
						
						
						//Cantidad de Cuotas en mora
						var CantidadMora = jLinq.from(jLinq.from(data).where(function(a){ 
							return parseFloat(a.Mora) > 0 
						}).select(function(a){ 
							return parseFloat(a.Mora) 
						})).sum().result;
						CantidadMora = parseFloat(CantidadMora);
						
						if(CantidadMora > 0 )
						{							
							fnShowNotification("Cliente con Mora","error",timerNotification);
							$("#txtDetailReference1").val("NO");
							fnAtvSetHeroState("is-bad","Cliente no solvente");
						}

						if(CantidadMora <= 0)
						{
							$("#txtDetailReference1").val("SI");
							fnAtvSetHeroState("is-ok","Cliente solvente");
						}
						
						//Fecha del proximo pago						
						var FechaProximoPago = jLinq.from(jLinq.from(data).select(function(a){ 
							return parseFloat(a.Mora) 
						})).max();
						
						
						var FechaProximoPago = jLinq.from(data).where(function(a){
							return parseFloat(a.Mora) == FechaProximoPago
						}).select();						
						FechaProximoPago = FechaProximoPago[0].dateApply;						
						$("#txtDetailReference2").val(FechaProximoPago);
						
						
						//Fecha de Vencimiento
						var FechaProximoPago = jLinq.from(jLinq.from(data).select(function(a){ 
							return parseFloat(a.Mora) 
						})).min();
						
						
						var FechaProximoPago = jLinq.from(data).where(function(a){
							return parseFloat(a.Mora) == FechaProximoPago
						}).select();						
						FechaProximoPago = FechaProximoPago[0].dateApply;						
						$("#txtDetailReference3").val(FechaProximoPago);
						
					}
					
					
					
					/**
					 * Cambia el color del panel del cliente segun su solvencia (igual que en agregar).
					 * @param state clase de estado: is-empty, is-ok, is-due, is-bad
					 * @param hint  texto de ayuda bajo el nombre del cliente
					 */
					function fnAtvSetHeroState(state, hint){
						$("#cardAtvCustomer").removeClass("is-empty is-ok is-due is-bad").addClass(state);
						$("#kpiAtvSolvencia").toggleClass("is-negative", state == "is-bad");
						$("#lblAtvHint").text(hint);
					}

					function validateForm(){
						var result 				= true;
						var timerNotification 	= 15000;
						
						//Validar Fecha						
						if($("#txtDate").val() == ""){
							fnShowNotification("Establecer Fecha al Documento","error",timerNotification);
							result = false;
						}					
					
						if(  $("#txtCustomerID").val() == "0" ||  $("#txtCustomerID").val() == varCustomerBillingDefaultID  ){
							fnShowNotification("Seleccione el cliente","error",timerNotification);
							result = false;
						}					
						
						return result;
					}
					
					function refreschChecked(){
						$("[type='checkbox']").not('select, .toggle, .multiselect').uniform();
						//$('.txtDebit').mask('000,000.00', {reverse: true});
						//$('.txtCredit').mask('000,000.00', {reverse: true});
						$('.txt-numeric').mask('000,000.00', {reverse: true});
					}
					
				</script>