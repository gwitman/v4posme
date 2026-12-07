				<!-- ./ page heading -->
				<script>				
					$(document).ready(function(){
						$('#txtStartOn').datepicker({format:"yyyy-mm-dd"});
						$('#txtStartOn').val(moment().format("YYYY-MM-DD"));						 						
						$("#txtStartOn").datepicker("update");												
						$('#txtEndOn').datepicker({format:"yyyy-mm-dd"});
						$('#txtEndOn').val(moment().format("YYYY-MM-DD"));	
						$("#txtEndOn").datepicker("update");						
						
						$(document).on("click","#print-btn-report",function(){
							var startOn					=	$("#txtStartOn").val();	
							var endOn					=	$("#txtEndOn").val();
							var warehouseID 			=	$("#txtWarehouseID").val();
							
							var horaInicial				=   $("#txtHoraInicial_hora").val();
							var minutoInicial			=   $("#txtHoraInicial_minuto").val();
							var zonaInicial				=   $("#txtHoraInicial_zona").val();
							//12 PM = 12 (no 24) y 12 AM = 00: una hora 24 vuelve invalida la fecha y el reporte sale sin movimientos
							var horaInicial				=   parseInt(horaInicial,10) % 12 + (zonaInicial == "PM" ? 12 : 0);
							var horaInicial				=   ("0"+horaInicial).slice(-2)+":"+minutoInicial+":00";
							
							
							var horaFinal				=   $("#txtHoraFinal_hora").val();
							var minutoFinal				=   $("#txtHoraFinal_minuto").val();
							var zonaFinal				=   $("#txtHoraFinal_zona").val();
							var horaFinal				=   parseInt(horaFinal,10) % 12 + (zonaFinal == "PM" ? 12 : 0);
							var horaFinal				=   ("0"+horaFinal).slice(-2)+":"+minutoFinal+":00";
							
							
							if(!( startOn == "" || endOn == "" ) ){
								fnWaitOpen();
								window.location	= "<?php echo base_url(); ?>/app_inventory_report/master_kardex/viewReport/true/startOn/"+startOn+
								"/endOn/"+endOn+"/warehouseID/"+warehouseID+
								"/horaInicial/"+horaInicial+"/horaFinal/"+horaFinal;
							}
							else{
								fnShowNotification("Completar los Parametros","error");
							}
						});
					});					
				</script>