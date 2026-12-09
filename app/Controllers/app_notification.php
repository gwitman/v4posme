<?php
//posme:2023-02-27
namespace App\Controllers;

class app_notification extends _BaseController
{


	/********************************************/
	/********************************************/
	/********************************************/
	///INICIO CORE SISTEMA
	/********************************************/
	/********************************************/
	/********************************************/
	
	//procesar las notificaciones
	//tomas las notifiaciones en remember e inserta en la talba error para que luesgo 
	//aparitr de esa tabla sea mostradas las notifcaicones en el sistema o cuando 
	//pase el barrido de envio de wahtap tome de esa tabla
	//o cuando paes el barrido de envioa de email tome de esa tabla los datos
	function fillCurrentNotification()
	{

		$tagName		= "LLENAR NOTI DE OBLIGACION";
		$objListCompany = $this->Company_Model->get_rows();
		$objTag			= $this->Tag_Model->get_rowByName($tagName);
		

		//Recorrer Empresas
		if ($objListCompany)
			foreach ($objListCompany as $i) {
				$objListItem		= $this->Remember_Model->getNotificationCompany($i->companyID);
				//Recorrer las Notificaciones
				if ($objListItem) {
					foreach ($objListItem as $noti) {
						
						
						$hoy_			= date_format(date_create(), "Y-m-d");
						$lastNoti 		= $hoy_; //date_format(date_create($noti->lastNotificationOn), "Y-m-d");

						//Recorrer desde la ultima notificacion, hasta la fecha de hoy
						//Este while solo se ejecuta una ves para la fecha de hoy
						while ($lastNoti <= $hoy_) {
							
							
							//Validar si se debe ejecutar la notificacion
							//Validar si la notificacion existe y obtener fechas de ejecucion
							$objListItemDetail		= $this->Remember_Model->getProcessNotification($noti->rememberID, $lastNoti);
							if ($objListItemDetail)
							{
								//Validar si se debe ejecutar la notificacion
								if ($objListItemDetail->diaProcesado == $noti->day) 
								{

									echo "<hr>";
									echo print_r($noti);									
									$item 					= $objListItemDetail;
									$mensaje				= "";
									$mensaje				.= "<span class='badge badge-important'>OBLIGACION</span>" . $item->title;
									$mensaje				.= " => " . $item->description . " => " . $item->Fecha . " => <span class='badge badge-important'>ATRAZO</span>";

									//Ver si el mensaje ya existe para el administrador
									$objError			= false;
									$data				= null;
									$errorID 			= 0;
									
									
									$data				= null;
									$data["notificated"] = "notificar obligacion";
									$data["tagID"]		= $objTag->tagID;
									$data["message"]	= $mensaje;
									$data["isActive"]	= 1;
									$data["createdOn"]	= date_format(date_create(), "Y-m-d H:i:s");
									$errorID			= $this->Error_Model->insert_app_posme($data);
								
								
								
									$objListUsuario				= $this->User_Tag_Model->get_rowByPK($objTag->tagID);
									if ($objListUsuario)
									{
										foreach ($objListUsuario as $usuario) 
										{	
										
											if ($objTag->sendNotificationApp)
											{
												$data					= null;
												$data["tagID"]			= $objTag->tagID;
												$data["notificated"]	= "notificar obligacion";
												$data["message"]		= $mensaje;
												$data["isActive"]		= 1;
												$data["userID"]			= $usuario->userID;
												$data["createdOn"]		= date_format(date_create(), "Y-m-d H:i:s");
												$this->Error_Model->insert_app_posme($data);
											}
											if ($objTag->sendEmail)
											{
												$data						= null;
												$data["errorID"]			= $errorID;
												$data["from"]				= EMAIL_APP;
												$data["to"]					= $usuario->email;
												$data["subject"]			= "notificar obligacion";
												$data["message"]			= $mensaje;
												$data["summary"]			= "notificar obligacion";
												$data["title"]				= "notificar obligacion";
												$data["tagID"]				= $objTag->tagID;
												$data["createdOn"]			= date_format(date_create(), "Y-m-d H:i:s");
												$data["isActive"]			= 1;
												$this->Notification_Model->insert_app_posme($data);
											}
										}
									}	
								}
							}
								
								
							//Actualizar Base de Datos
							$dataRemember						= NULL;
							$dataRemember["lastNotificationOn"]	= $lastNoti;
							$this->Remember_Model->update_app_posme($noti->rememberID, $dataRemember);
							//Siguiente Fecha
							$lastNoti = date_format(date_add(date_create($lastNoti), date_interval_create_from_date_string("1 days")), "Y-m-d");
						}
					}
				}
			}
	}
	function fillSendWhatsappOrEmail()
	{

		$tagName			= "LLENAR NOTI DE ENVIO DE EMAIL Y ENVIO DE WHATAPP MASIVO";
		$objListCompany 	= $this->Company_Model->get_rows();
		$objTag				= $this->Tag_Model->get_rowByName($tagName);
		$objListUsuario		= $this->User_Tag_Model->get_rowByPK($objTag->tagID);
		$objListCustomer 	= $this->Customer_Model->get_rowByCompany_phoneAndEmail(APP_COMPANY);
		$objListEmail		= $this->Entity_Email_Model->get_rowByCompany(APP_COMPANY);
		$objParameter		= $this->core_web_parameter->getParameter("CORE_CSV_SPLIT", APP_COMPANY);
		$characterSplie 	= $objParameter->value;

		//Recorrer Empresas
		if ($objListCompany)
		{
			foreach ($objListCompany as $i) {
				$objListItem		= $this->Remember_Model->getNotificationCompanyByTagId($i->companyID, $objTag->tagID);
				//Recorrer las Notificaciones
				if ($objListItem) {
					foreach ($objListItem as $noti) {
						//Leer archivo   que esta en remember
						$path 	= PATH_FILE_OF_APP . "/company_" . APP_COMPANY . "/component_76/component_item_" . $noti->rememberID;
						$path 	= $path . '/send.csv';
						$table 			= null;
						$fila 			= 0;

						if (file_exists($path)) {
							$this->csvreader->separator = $characterSplie;
							$table 			= $this->csvreader->parse_file($path);

							if ($table) {
								if (count($table) >= 1) {
									if (!array_key_exists("Destino", $table[0])) {
										$table = null;
									}
									if (!array_key_exists("Mensaje", $table[0])) {
										$table = null;
									}

									if (!is_null($table)) {
										$objListCustomer = array();
										foreach ($table as $row) {
											$rowx 					= array();
											$rowx["firstName"] 		= "";
											$rowx["phoneNumber"] 	= $row["Destino"];
											$rowx["mensaje"] 		= $row["Mensaje"];
											array_push($objListCustomer, $rowx);
										}
									}
								}
							}
						}






						$hoy_			= date_format(date_create(), "Y-m-d");
						$lastNoti 		= $hoy_; //date_format(date_create($noti->lastNotificationOn), "Y-m-d");


						//Recorrer desde la ultima notificacion, hasta la fecha de hoy
						while ($lastNoti <= $hoy_) {

							//Validar si Ya esta procesado el Dia.						
							$objListItemDetail		= $this->Remember_Model->getProcessNotification($noti->rememberID, $lastNoti);
							if ($objListItemDetail)
							{
								if ($objListItemDetail->diaProcesado == $noti->day) 
								{

									
									$item 					= $objListItemDetail;
									$mensaje				=  " ";
									$mensaje				.= " ";
									$mensaje				.= " => " . $item->description;
									$mensaje				.= " ";

									//Ver si el mensaje ya existe para el administrador
									$data				= null;
									$errorID 			= 0;
									$data				= null;
									$data["notificated"] = "mensaje al cliente";
									$data["tagID"]		= $objTag->tagID;
									$data["message"]	= $mensaje;
									$data["isActive"]	= 1;
									$data["createdOn"]	= date_format(date_create(), "Y-m-d H:i:s");
									$errorID			= $this->Error_Model->insert_app_posme($data);
									
									//Lista de Usuarios
									if ($objListCustomer)
									{
										foreach ($objListCustomer as $usuarioX) {

											$phoneNumber  	= $item->leerFile == 1 ? $usuarioX["phoneNumber"] : $usuarioX->phoneNumber;
											$firstName  	= $item->leerFile == 1 ? $usuarioX["firstName"] : $usuarioX->firstName;

											if ($objTag->sendSMS == "1") 
											{
												
												$data						= null;
												$data["errorID"]			= $errorID;
												$data["from"]				= PHONE_POSME;
												$data["to"]					= $firstName;
												$data["phoneFrom"]			= PHONE_POSME;
												$data["phoneTo"]			= $phoneNumber;
												$data["programDate"]		= $hoy_;
												$data["programHour"]		= "00:00:00";
												$data["subject"]			= "notificacion";
												$data["message"]			= $mensaje;
												$data["summary"]			= "summary... ";
												$data["title"]				= "title";
												$data["tagID"]				= $objTag->tagID;
												$data["createdOn"]			= date_format(date_create(), "Y-m-d H:i:s");
												$data["isActive"]			= 1;
												$this->Notification_Model->insert_app_posme($data);
											}
											
										}
											
									}
									


									//tag con correo
									if ($objListEmail)
									{
										foreach ($objListEmail as $customerX) 
										{
											
											$phoneNumber  	= $item->leerFile == 1 ? $customerX["phoneNumber"] : $customerX->email;
											$firstName  	= $item->leerFile == 1 ? $customerX["firstName"] : $customerX->email;


											if ($objTag->sendEmail == "1") {
												
												$data						= null;
												$data["errorID"]			= $errorID;
												$data["from"]				= EMAIL_APP;
												$data["to"]					= $phoneNumber;
												$data["subject"]			= "notificar obligacion";
												$data["message"]			= $mensaje;
												$data["summary"]			= "notificar obligacion";
												$data["title"]				= "notificar obligacion";
												$data["tagID"]				= $objTag->tagID;
												$data["createdOn"]			= date_format(date_create(), "Y-m-d H:i:s");
												$data["isActive"]			= 1;
												$this->Notification_Model->insert_app_posme($data);
											}
										}
									}
								}
							}

							//Actualizar Base de Datos
							$dataRemember						= NULL;
							$dataRemember["lastNotificationOn"]	= $lastNoti;
							$this->Remember_Model->update_app_posme($noti->rememberID, $dataRemember);
							//Siguiente Fecha
							$lastNoti = date_format(date_add(date_create($lastNoti), date_interval_create_from_date_string("1 days")), "Y-m-d");
						}
					}
				}
			}
		}
	}
	//mostrar las notificaciones en sistema, de si falta la tasa de cambio
	function fillTipoCambio()
	{

		$tagName		= "LLENAR NOTI TIPO DE CAMBIO";
		$date_			= date_format(date_create(), "Y-m-d");
		$objListCompany = $this->Company_Model->get_rows();
		$objTag			= $this->Tag_Model->get_rowByName($tagName);
		if ($objListCompany)
			foreach ($objListCompany as $i) {
				$defaultCurrencyID	= $this->core_web_currency->getCurrencyDefault($i->companyID)->currencyID;
				$reportCurrencyID	= $this->core_web_currency->getCurrencyExternal($i->companyID)->currencyID;

				try {
					$exchangeRate		= $this->core_web_currency->getRatio($i->companyID, $date_, 1, $reportCurrencyID, $defaultCurrencyID);
					
				} catch (\Exception $e) 
				{
					$mensaje			= $e->getMessage();
					$data				= null;
					$errorID 			= 0;					
					$data["notificated"] = "tipo de cambio...";
					$data["tagID"]		= $objTag->tagID;
					$data["message"]	= $mensaje;
					$data["isActive"]	= 1;
					$data["createdOn"]	= date_format(date_create(), "Y-m-d H:i:s");
					$errorID			= $this->Error_Model->insert_app_posme($data);
				
					//tag con correo
					if ($objTag->sendEmail) {
						$objListUsuario				= $this->User_Tag_Model->get_rowByPK($objTag->tagID);
						if ($objListUsuario)
							foreach ($objListUsuario as $usuario) {
								$data						= null;
								$data["errorID"]			= $errorID;
								$data["from"]				= EMAIL_APP;
								$data["to"]					= $usuario->email;
								$data["subject"]			= "TIPO DE CAMBIO";
								$data["message"]			= $mensaje;
								$data["summary"]			= "TIPO DE CAMBIO NO INGRESADO";
								$data["title"]				= "TIPO DE CAMBIO";
								$data["tagID"]				= $objTag->tagID;
								$data["createdOn"]			= date_format(date_create(), "Y-m-d H:i:s");
								$data["isActive"]			= 1;
								$this->Notification_Model->insert_app_posme($data);
							
							}
					}

					//tag con notificacion
					if ($objTag->sendNotificationApp) {
						$objListUsuario				= $this->User_Tag_Model->get_rowByPK($objTag->tagID);
						if ($objListUsuario)
							foreach ($objListUsuario as $usuario) {
								$data					= null;
								$data["tagID"]			= $objTag->tagID;
								$data["notificated"]	= "tasa de cambio";
								$data["message"]		= $mensaje;
								$data["isActive"]		= 1;
								$data["userID"]			= $usuario->userID;
								$data["createdOn"]		= date_format(date_create(), "Y-m-d H:i:s");
								$this->Error_Model->insert_app_posme($data);
							
							}
					}
				}
			}
	}
	//mostrar las notificaciones en sistema, de inventarios minimos
	function fillInventarioMinimo()
	{

		$tagName		= "LLENAR NOTI INVENTARIO MINIMO";
		$objListCompany = $this->Company_Model->get_rows();
		$objTag			= $this->Tag_Model->get_rowByName($tagName);
		if ($objListCompany)
			foreach ($objListCompany as $i) {
				$objListItem		= $this->Itemwarehouse_Model->get_rowLowMinimus($i->companyID);
				if ($objListItem) {
					foreach ($objListItem as $item) {
						$mensaje			 = "";
						$mensaje			.= "<span class='badge badge-warning'>PRODUCTO</span>:" . $item->itemNumber . " " . $item->itemName . "<br/>";
						$mensaje			.= "<span class='badge badge-warning'>BODEGA</span>:" .   $item->warehouseNumber . " " . $item->warehouseName . "<br/>";
						$mensaje			.= "<span class='badge badge-warning'>CANTIDAD</span>:" . $item->quantity . ",<span class='badge badge-warning'>CANTIDAD MINIMA</span>:" . $item->quantityMin;

						
						$data				= null;
						$errorID 			= 0;
						$data["notificated"] = "inventario minimo";
						$data["tagID"]		= $objTag->tagID;
						$data["message"]	= $mensaje;
						$data["isActive"]	= 1;
						$data["createdOn"]	= date_format(date_create(), "Y-m-d H:i:s");
						$errorID			= $this->Error_Model->insert_app_posme($data);
				

						//tag con correo
						if ($objTag->sendEmail) {
							$objListUsuario				= $this->User_Tag_Model->get_rowByPK($objTag->tagID);
							if ($objListUsuario)
								foreach ($objListUsuario as $usuario) {
									$data						= null;
									$data["errorID"]			= $errorID;
									$data["from"]				= EMAIL_APP;
									$data["to"]					= $usuario->email;
									$data["subject"]			= "INVENTARIO MINIMO";
									$data["message"]			= $mensaje;
									$data["summary"]			= "INVENTARIO MINIMO";
									$data["title"]				= "INVENTARIO MINIMO";
									$data["tagID"]				= $objTag->tagID;
									$data["createdOn"]			= date_format(date_create(), "Y-m-d H:i:s");
									$data["isActive"]			= 1;
									$this->Notification_Model->insert_app_posme($data);
								
								}
						}

						//tag con notificacion
						if ($objTag->sendNotificationApp) 
						{
							$objListUsuario				= $this->User_Tag_Model->get_rowByPK($objTag->tagID);
							if ($objListUsuario)
								foreach ($objListUsuario as $usuario) {
									
									$data					= null;
									$data["tagID"]			= $objTag->tagID;
									$data["notificated"]	= "inventario minimo";
									$data["message"]		= $mensaje;
									$data["isActive"]		= 1;
									$data["userID"]			= $usuario->userID;
									$data["createdOn"]		= date_format(date_create(), "Y-m-d H:i:s");
									$this->Error_Model->insert_app_posme($data);
								
								}
						}
					}
				}
			}
	}
	
	//mostrar las notificaciones en sistema, de inventarios minimos no envia email
	function fillInventarioMinimoNotEmailSiApp()
	{

		$tagName		= "LLENAR NOTI INVENTARIO MINIMO";
		$objListCompany = $this->Company_Model->get_rows();
		$objTag			= $this->Tag_Model->get_rowByName($tagName);
		if ($objListCompany)
			foreach ($objListCompany as $i) {
				$objListItem		= $this->Itemwarehouse_Model->get_rowLowMinimus($i->companyID);
				if ($objListItem) {
					foreach ($objListItem as $item) {
						$mensaje			 = "";
						$mensaje			.= "<span class='badge badge-warning'>PRODUCTO</span>:" . $item->itemNumber . " " . $item->itemName . "<br/>";
						$mensaje			.= "<span class='badge badge-warning'>BODEGA</span>:" .   $item->warehouseNumber . " " . $item->warehouseName . "<br/>";
						$mensaje			.= "<span class='badge badge-warning'>CANTIDAD</span>:" . $item->quantity . ",<span class='badge badge-warning'>CANTIDAD MINIMA</span>:" . $item->quantityMin;

						//tag con notificacion
						if ($objTag->sendNotificationApp) 
						{
							$objListUsuario				= $this->User_Tag_Model->get_rowByPK($objTag->tagID);
							if ($objListUsuario)
								foreach ($objListUsuario as $usuario) {
									
									$data					= null;
									$data["tagID"]			= $objTag->tagID;
									$data["notificated"]	= "inventario minimo";
									$data["message"]		= $mensaje;
									$data["isActive"]		= 1;
									$data["userID"]			= $usuario->userID;
									$data["createdOn"]		= date_format(date_create(), "Y-m-d H:i:s");
									$this->Error_Model->insert_app_posme($data);
								
								}
						}
					}
				}
			}
	}
	
	
	function fillInventarioFechaVencimiento()
	{
		$tagName		= "LLENAR NOTI DE PRODUCTOS VENCIDOS";
		$objListCompany = $this->Company_Model->get_rows();
		$objTag			= $this->Tag_Model->get_rowByName($tagName);
		if ($objListCompany) {
			foreach ($objListCompany as $i) {
				$objListItem		= $this->Item_Warehouse_Expired_Model->getBy_ItemIDAproxVencimiento($i->companyID);
				if ($objListItem) {
					foreach ($objListItem as $item) {
						$mensaje			 = "";
						$mensaje			.= "<span class='badge badge-warning'>PRODUCTO</span>:" . $item->itemNumber . " " . $item->itemName . "<br/>";
						$mensaje			.= "<span class='badge badge-warning'>BODEGA</span>:" . $item->warehouseNumber . " " . $item->warehouseName . "<br/>";
						$mensaje			.= "<span class='badge badge-warning'>CANTIDAD</span>:" . $item->quantity . "----(" . $item->dateExpired . ")<span class='badge badge-warning'>VENCIMIENTO</span>:";

						//insertar error
						$data				= null;
						$errorID 			= 0;
						$data["notificated"] = "fecha de vencimiento";
						$data["tagID"]		= $objTag->tagID;
						$data["message"]	= $mensaje;
						$data["isActive"]	= 1;
						$data["createdOn"]	= date_format(date_create(), "Y-m-d H:i:s");
						$errorID			= $this->Error_Model->insert_app_posme($data);
				

						//tag con correo
						if ($objTag->sendEmail) {
							$objListUsuario				= $this->User_Tag_Model->get_rowByPK($objTag->tagID);
							if ($objListUsuario)
								foreach ($objListUsuario as $usuario) {
									
									$data						= null;
									$data["errorID"]			= $errorID;
									$data["from"]				= EMAIL_APP;
									$data["to"]					= $usuario->email;
									$data["subject"]			= "INVENTARIO VENCIMIENTO";
									$data["message"]			= $mensaje;
									$data["summary"]			= "INVENTARIO VENCIMIENTO";
									$data["title"]				= "INVENTARIO VENCIMIENTO";
									$data["tagID"]				= $objTag->tagID;
									$data["createdOn"]			= date_format(date_create(), "Y-m-d H:i:s");
									$data["isActive"]			= 1;
									$this->Notification_Model->insert_app_posme($data);
								
								}
						}

						//tag con notificacion
						if ($objTag->sendNotificationApp) {
							$objListUsuario				= $this->User_Tag_Model->get_rowByPK($objTag->tagID);
							if ($objListUsuario) {
								foreach ($objListUsuario as $usuario) {
									$data					= null;
									$data["tagID"]			= $objTag->tagID;
									$data["notificated"]	= "fecha de vencimiento";
									$data["message"]		= $mensaje;
									$data["isActive"]		= 1;
									$data["userID"]			= $usuario->userID;
									$data["createdOn"]		= date_format(date_create(), "Y-m-d H:i:s");
									$this->Error_Model->insert_app_posme($data);
								
								}
							}
						}
					}
				}
			}
		}
	}
	//mostrar las notificaciones en sistema, de cumple de clientes
	function fillCumpleayo()
	{
		$tagName		= "LLENAR NOTI FELIZ CUMPLE";
		$objTag			= $this->Tag_Model->get_rowByName($tagName);

		//Para cada empresa
		$objListCompany = $this->Company_Model->get_rows();
		if ($objListCompany)
			foreach ($objListCompany as $i) {

				//Obtener los cumple de la empresa
				$mensaje			= null;
				$objListItem		= $this->Customer_Model->get_happyBirthDay($i->companyID);


				if ($objListItem)
					foreach ($objListItem as $usuario) {
						$mensaje					= "<span class='badge badge-info'>FELIZ CUMPLE</span>:" . $usuario->firstName . " : =>" . $usuario->birthDate . " AVISO DEL PERIODO = " . date_format(date_create(), "Y");

						//Enviar Mensaje por Correo
						//Notificaciones al administrador
						$data				= null;
						$errorID 			= 0;
						$data				= null;
						$data["notificated"] = "cumple";
						$data["tagID"]		= $objTag->tagID;
						$data["message"]	= $mensaje;
						$data["isActive"]	= 1;
						$data["createdOn"]	= date_format(date_create(), "Y-m-d H:i:s");
						$errorID			= $this->Error_Model->insert_app_posme($data);

						//Notificacioin a los usuarios
						if ($objTag->sendNotificationApp) {
							$objListUsuario				= $this->User_Tag_Model->get_rowByPK($objTag->tagID);
							//Lista de Usuarios
							if ($objListUsuario)
								foreach ($objListUsuario as $usuario) {
									$data					= null;
									$data["tagID"]			= $objTag->tagID;
									$data["notificated"]	= "FELIZ CUMPLE";
									$data["message"]		= $mensaje;
									$data["isActive"]		= 1;
									$data["userID"]			= $usuario->userID;
									$data["createdOn"]		= date_format(date_create(), "Y-m-d H:i:s");
									$this->Error_Model->insert_app_posme($data);
								}
						}
					}
			}
	}
	//mostrar las notificaciones en sistema, de cuotas atrazadas
	function fillCuotaAtrasada()
	{

		$tagName		= "LLENAR NOTI CUOTA A TRASADA";
		$objListCompany = $this->Company_Model->get_rows();
		$objTag			= $this->Tag_Model->get_rowByName($tagName);

		//Lista de empresa
		if ($objListCompany)
			foreach ($objListCompany as $i) {
				$objListItem		= $this->Customer_Credit_Amortization_Model->get_rowShareLate($i->companyID);
				//Lista de Avisos
				if ($objListItem) {
					foreach ($objListItem as $item) {
						$objCurrency		= $this->Currency_Model->get_rowByPK($item->currencyID);
						$mensaje			= "";
						$mensaje			.= "<span class='badge badge-success'>CLIENTE</span>:" . $item->customerNumber . "-" . $item->firstName . " " . $item->lastName . " => ";
						$mensaje			.= "" . $item->documentNumber . " => " . $item->dateApply . " => <span class='badge badge-success'>ATRAZO</span>: " . $objCurrency->simbol . " " . sprintf("%01.2f", $item->remaining);

						//Ver si el mensaje ya existe para el administrador
						$data				= null;
						$errorID 			= 0;
						$data				= null;
						$data["notificated"] = "cuota atrasada";
						$data["tagID"]		= $objTag->tagID;
						$data["message"]	= $mensaje;
						$data["isActive"]	= 1;
						$data["createdOn"]	= date_format(date_create(), "Y-m-d H:i:s");
						$errorID			= $this->Error_Model->insert_app_posme($data);
					

						//tag con correo
						if ($objTag->sendEmail) {
							$objListUsuario				= $this->User_Tag_Model->get_rowByPK($objTag->tagID);
							if ($objListUsuario)
								foreach ($objListUsuario as $usuario) {
									$data						= null;
									$data["errorID"]			= $errorID;
									$data["from"]				= EMAIL_APP;
									$data["to"]					= $usuario->email;
									$data["subject"]			= "CUOTA ATRASADA";
									$data["message"]			= $mensaje;
									$data["summary"]			= "CUOTA ATRASADA";
									$data["title"]				= "CUOTA ATRASADA";
									$data["tagID"]				= $objTag->tagID;
									$data["createdOn"]			= date_format(date_create(), "Y-m-d H:i:s");
									$data["isActive"]			= 1;
									$this->Notification_Model->insert_app_posme($data);
								
								}
						}


						//tag con notificacion
						if ($objTag->sendNotificationApp) {
							$objListUsuario				= $this->User_Tag_Model->get_rowByPK($objTag->tagID);
							//Lista de Usuarios
							if ($objListUsuario)
								foreach ($objListUsuario as $usuario) {
									
									$data					= null;
									$data["tagID"]			= $objTag->tagID;
									$data["notificated"]	= "cuota atrasada";
									$data["message"]		= $mensaje;
									$data["isActive"]		= 1;
									$data["userID"]			= $usuario->userID;
									$data["createdOn"]		= date_format(date_create(), "Y-m-d H:i:s");
									$this->Error_Model->insert_app_posme($data);
								
								}
						}
					}
				}
			}
	}
	//crear las notificaciones en la base de datos. para revisar cuales son las siguientes visitas
	function fillNextVisit($companyID = "")
	{
		$tagName		= "LLENAR NOTI PROXIMA VISITA";
		$objTag			= $this->Tag_Model->get_rowByName($tagName);
		$companyID 		= APP_COMPANY;
		$objLTM			= $this->Transaction_Master_Model->get_rowByNotification($companyID);

		if ($objLTM) {
			//Recorrer lista de transacciones
			foreach ($objLTM as $objTM) {

				$mensaje			= "";
				$mensaje			.= "<span class='badge badge-success'>TELEFONO</span>:" . $objTM->numberPhone . " => ";
				$mensaje			.= $objTM->transactionNumber . " => " . $objTM->note;

				if ($objTag->sendNotificationApp) {
					//lista de usuarios
					$objListUsuario				= $this->User_Tag_Model->get_rowByPK($objTag->tagID);
					if ($objListUsuario) {
						foreach ($objListUsuario as $usuario) {
							$data					= null;
							$data["tagID"]			= $objTag->tagID;
							$data["notificated"]	= "proxima visita";
							$data["message"]		= $mensaje;
							$data["isActive"]		= 1;
							$data["userID"]			= $usuario->userID;
							$data["createdOn"]		= date_format(date_create(), "Y-m-d H:i:s");
							$erroID 				= $this->Error_Model->insert_app_posme($data);
						}
					}
				}

				//actualizar notificacion
				$dataTM 					= null;
				$dataTM["notificationID"] 	= 1;
				$this->Transaction_Master_Model->update_app_posme($objTM->companyID, $objTM->transactionID, $objTM->transactionMasterID, $dataTM);
			}
		}


		return view('core_template/close'); //--finview-r

	}
	
	function generateClearData($companyID = "")
	{
		
		$companyID			= APP_COMPANY;
		$branchID 			= APP_BRANCH;
		$loginID			= APP_USERADMIN;
		$componentPeriodID	= 0;
		$componentCycleID	= 0;
					
		$query									= "CALL pr_core_clear_data(?,?,?,@resultMayorization);";
		$resultMayorizate						= $this->Bd_Model->executeRender(
			$query,[$companyID,$branchID,$loginID]
		);	
		
		$query									= "SELECT @resultMayorization as codigo";
		$resultMayorizate						= $this->Bd_Model->executeRender($query,null);	
		echo "SUCCESS";
	}
	
	/*ejecutar cada 2 horas*/
	//curl "https://posme.net/v4posme/chic/public/app_notification/generatedTransactionOutputByFormulate"
	//0 */2 * * *
	function generatedTransactionOutputByFormulate($companyID = "")
	{
		try{ 
		
			$companyID			= APP_COMPANY;
			$branchID 			= APP_BRANCH;
			$loginID			= APP_USERADMIN;
			$componentPeriodID	= 0;
			$componentCycleID	= 0;
			
			
						
			$query									= "CALL pr_inventory_create_transaction_output_by_formulated(?,?,?,?,?,@resultMayorization);";
			$resultMayorizate						= $this->Bd_Model->executeRender(
				$query,[$companyID,$branchID,$loginID,$componentPeriodID,$componentCycleID]
			);	
			
			$query									= "SELECT @resultMayorization as codigo";
			$resultMayorizate						= $this->Bd_Model->executeRender($query,null);			
			
			
			$resultMayorizate						= $this->Log_Model->get_rowByPK($companyID,$branchID,$loginID,'');
			$resultMayorizateTransactionID			= $this->Log_Model->get_rowByNameParameterOutput($companyID,$branchID,$loginID,'','pr_inventory_create_transaction_output_by_formulated_transactionID');
			$resultMayorizateTransactionMasterIDID	= $this->Log_Model->get_rowByNameParameterOutput($companyID,$branchID,$loginID,'','pr_inventory_create_transaction_output_by_formulated_transactionMasterID');
			$resultMayorizateTransactionID 			= $resultMayorizateTransactionID->description;
			$resultMayorizateTransactionMasterIDID	= $resultMayorizateTransactionMasterIDID->description;
			
			//Ingresar en Kardex.
			$this->core_web_inventory->calculateKardexNewOutput($companyID,$resultMayorizateTransactionID,$resultMayorizateTransactionMasterIDID);			
			
			//Crear Conceptos.
			$this->core_web_concept->otheroutput($companyID,$resultMayorizateTransactionID,$resultMayorizateTransactionMasterIDID);
			
			
			return $this->response->setJSON(array(
				'error'   => false,
				'message' => "SUCCESS",
				'result'  => $resultMayorizate
			));//--finjson
			
			
		}
		catch(\Exception $ex){
			
			return $this->response->setJSON(array(
				'error'   => true,
				'message' => $ex->getLine()." ".$ex->getMessage()
			));//--finjson
		}	

	}
	function getNotificationShowInApp($userName)
	{
		if ($userName !== null) {
			$queryResult = $this->Customer_Frecuency_Actuations_Model->get_rowExpiredRegisters($userName);
			return $this->response->setJson([
				"username" => $userName,
				"error" => false,
				"message" => "success",
				"data" => $queryResult
			]);
		} else {
			return $this->response->setJson([
				"error" => true,
				"message" => "Username is required",
				"username" => $userName
			]);
		}
	}
	function sendEmailItemExpired()
	{
		
		$emailProperty  = $this->core_web_parameter->getParameter("CORE_PROPIETARY_EMAIL", APP_COMPANY);
		$emailProperty  = $emailProperty->value;
		$objCompany  	= $this->Company_Model->get_rowByPK(APP_COMPANY);

		$objNotificar = $this->Item_Model->get_rowByItemExpiredAndDayParameter(APP_COMPANY,"9,10");
		if ($objNotificar)
		{
			$table 	= "";
			$table	= $table."<table style='width:100%'>";
			
			$table	= $table."<thead>";
			$table	= $table."<tr>";
				$table	= $table."<th>";
					$table	= $table."Codigo";
				$table	= $table."</th>";
				$table	= $table."<th>";
					$table	= $table."Nombre";
				$table	= $table."</th>";
				$table	= $table."<th>";
					$table	= $table."Bodega";
				$table	= $table."</th>";
				$table	= $table."<th>";
					$table	= $table."Cantidad";
				$table	= $table."</th>";
				$table	= $table."<th>";
					$table	= $table."Expiracion";
				$table	= $table."</th>";
			$table	= $table."</tr>";
			$table	= $table."<thead>";
				
			$table	= $table."<tbody>";
			foreach ($objNotificar as $i) 
			{
				$table	= $table."<tr>";
					$table	= $table."<td>";
						$table	= $table."".$i->itemNumber.""."";
					$table	= $table."</td>";
					$table	= $table."<td>";
						$table	= $table."".$i->name.""."";
					$table	= $table."</td>";
					$table	= $table."<td>";
						$table	= $table."".$i->warehouseName.""."";
					$table	= $table."</td>";
					$table	= $table."<td>";
						$table	= $table."".$i->quantity.""."";
					$table	= $table."</td>";
					$table	= $table."<td>";
						$table	= $table."".$i->dateExpired.""."";
					$table	= $table."</td>";
				$table	= $table."</tr>";
			}
			$table	= $table."</tbody>";
			$table	= $table."</table>";
			
			$subject 				= "Productos por vencer";
			$params_["objCompany"]  = $objCompany;			
			$params_["mensaje"]  	= $table;				
			$body  					= /*--inicio view*/ view('core_template/email_notificacion', $params_); //--finview
			
			$resultSend01 = $this->core_web_email->queueEmail(APP_COMPANY, $emailProperty, $subject, $body, array(), "app_notification::sendEmailItemExpired");

		}
		echo "SUCCESS";
	}
	//mandar las notificacioneds que estan guardadas, mandarlas por correo
	function sendEmail()
	{
		//Cargar Libreria

		//Obtener lista de email
		$objListNotification = $this->Notification_Model->get_rowsEmail(20);
		if ($objListNotification)
			foreach ($objListNotification as $i) {

				$data["sendOn"]			= date_format(date_create(), "Y-m-d H:i:s");
				$data["sendEmailOn"]	= date_format(date_create(), "Y-m-d H:i:s");

				//Destino invalido: se marca como procesada para que no se reintente en cada ejecucion
				if (count($this->core_web_email->normalizeRecipients($i->to)) == 0)
				{
					log_message("error", "[app_notification::sendEmail] notificacion " . $i->notificationID . " descartada, correo invalido: " . $i->to);
					$this->Notification_Model->update_app_posme($i->notificationID, $data);
					continue;
				}

				//Los datos vienen del formulario publico: se escapan antes de armar el HTML
				$mensaje = "Hola mi nombre es:" . htmlspecialchars((string)$i->title) . " agende una cita con el objetivo " . htmlspecialchars((string)$i->message) . " (" . htmlspecialchars((string)$i->phoneFrom) . " " . htmlspecialchars((string)$i->from) . ")";

				//Solo se marca como enviada si quedo en la cola o se envio; si no, se reintenta en la siguiente ejecucion
				if ($this->core_web_email->queueEmail(APP_COMPANY, $i->to, $i->subject, $mensaje, array("fromName" => HELLOW), "app_notification::sendEmail"))
					$this->Notification_Model->update_app_posme($i->notificationID, $data);
				else
					log_message("error", "[app_notification::sendEmail] notificacion " . $i->notificationID . " no enviada: " . $this->core_web_email->getLastError());
			}

		echo "SUCCESS";
	}
	function sendWhatsappPosMeSendMessage()
	{
		//Cargar Libreria
		//Obtener lista de email
		$objListNotification = $this->Notification_Model->get_rowsWhatsappPosMeSendMessage(20);
		if ($objListNotification)
		{
			foreach ($objListNotification as $i) 
			{


				/////////////////////////////////////////////
				/////////////////////////////////////////////
				/////////////////////////////////////////////
				//Enviar Whatsapp
				/////////////////////////////////////////////
				/////////////////////////////////////////////
				/////////////////////////////////////////////
				if ($this->core_web_whatsap->validSendMessage(APP_COMPANY)) 
				{
					$this->core_web_whatsap->queueWhatsappMessage(APP_COMPANY, $i->phoneTo, "Hola " . $i->to . " " . $i->message, "evolution", [], "sendWhatsappPosMeSendMessage");
					$data["sendOn"]			= date_format(date_create(), "Y-m-d H:i:s");
					$data["sendWhatsappOn"]	= date_format(date_create(), "Y-m-d H:i:s");
					$this->Notification_Model->update_app_posme($i->notificationID, $data);
				}
			}
		}
		echo "SUCCESS";
	}
	function sendWhatsappPosMeCalendar()
	{

		//Obtener lista de email
		$objListNotification = $this->Notification_Model->get_rowsWhatsappPosMeCalendar(20);
		if ($objListNotification)
		{
			foreach ($objListNotification as $i) 
			{


				/////////////////////////////////////////////
				/////////////////////////////////////////////
				/////////////////////////////////////////////
				//Enviar Whatsapp
				/////////////////////////////////////////////
				/////////////////////////////////////////////
				/////////////////////////////////////////////
				if ($this->core_web_whatsap->validSendMessage(APP_COMPANY)) {
					//Destino vacio = dueño del comercio (WHATSAP_CURRENT_PROPIETARY_COMMERSE)
					$this->core_web_whatsap->queueWhatsappMessage(APP_COMPANY, "", "Hola mi nombre es:" . $i->title . " agende una cita con el objetivo " . $i->message . " (" . $i->phoneFrom . " " . $i->from . ")", "evolution", [], "sendWhatsappPosMeCalendar");
					$data["sendOn"]			= date_format(date_create(), "Y-m-d H:i:s");
					$data["sendWhatsappOn"]	= date_format(date_create(), "Y-m-d H:i:s");
					$this->Notification_Model->update_app_posme($i->notificationID, $data);
				}
			}
		}
		echo "SUCCESS";
	}
	
	
	
	/********************************************/
	/********************************************/
	/********************************************/
	///FIN CORE SISTEMA
	/********************************************/
	/********************************************/
	/********************************************/
	
	
	
	
	
	
	//mandar reporte de caja
	function file_job_send_report_daly_reprote_de_caja($companyID = "")
	{
		ini_set('max_execution_time', 0);
		$companyID 		= helper_SegmentsByIndex($this->uri->getSegments(), 1, $companyID);
		$versionTest 	= "";

		//Obtener parametros
		$parameterEmail = $this->core_web_parameter->getParameter("CORE_PROPIETARY_EMAIL", APP_COMPANY);
		$parameterEmail = $parameterEmail->value;

		$parameterBalance = $this->core_web_parameter->getParameter("CORE_CUST_PRICE_BALANCE", APP_COMPANY);
		$parameterBalance = $parameterBalance->value;

		$parameterLastNotification 		= $this->core_web_parameter->getParameter("CORE_LAST_NOTIFICACION", APP_COMPANY);
		$parameterLastNotificationId 	= $parameterLastNotification->parameterID;
		$parameterLastNotification 		= $parameterLastNotification->value;


		$parameterDaySleep					= $this->core_web_parameter->getParameter("INVOICE_BILLING_DAY_SLEEP", $companyID);
		$parameterDaySleep					= $parameterDaySleep->value;

		$tocken			= '';
		//Obtener compania
		$objCompany 	= $this->Company_Model->get_rowByPK($companyID);
		//Get Logo
		$objParameter	= $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO", $companyID);



		$fechaNowWile  		= \DateTime::createFromFormat('Y-m-d', $parameterLastNotification);  			//ahora		
		$fechaNowWile		= $fechaNowWile->modify('-' . $parameterDaySleep . ' day');


		$fechaBeforeWile  	= \DateTime::createFromFormat('Y-m-d', date("Y-m-d"));
		$fechaBeforeWile	= $fechaBeforeWile->modify('-' . $parameterDaySleep . ' day');





		$fechaNow  		= $fechaNowWile->format("Y-m-d");
		$fechaBefore	= "";
		if (intval($parameterDaySleep) == 0) {
			$fechaBefore	= $fechaBeforeWile->format("Y-m-d 23:59:59");
		} else {
			$fechaBefore	= $fechaBeforeWile->format("Y-m-d");
		}

		echo "Procesando Envio: " . $fechaNow . ", Al " . $fechaBefore . "<br/>";


		//Reporte de Caja
		//
		//////////////////////////////////////////////////
		//////////////////////////////////////////////////		
		$authorization		= 0;
		$query			= "CALL pr_box_get_report_abonos(?,?,?,?,?,?,?,?);";
		$objData		= $this->Bd_Model->executeRender(
			$query,
			[APP_USERADMIN, $tocken, APP_COMPANY, $authorization, $fechaNow, $fechaBefore, 0,0]
		);
		//Get Datos de Facturacion				
		$query			= "CALL pr_sales_get_report_sales_summary(?,?,?,?,?,?,?,?,?,?,?);";
		$objDataSales	= $this->Bd_Model->executeRender(
			$query,
			[APP_COMPANY, $tocken, APP_USERADMIN, $fechaNow, $fechaBefore, 0, "-1", 0,0,0,0]
		);

		$query					= "CALL pr_sales_get_report_sales_summary_credit(?,?,?,?,?,?,?,?);";
		$objDataSalesCredito	= $this->Bd_Model->executeRender(
			$query,
			[APP_COMPANY, $tocken, APP_USERADMIN, $fechaNow, $fechaBefore, 0, "-1",0]
		);

		//Get Datos de Entrada de Efectivo y Salida				
		$query			= "CALL pr_box_get_report_input_cash(?,?,?,?,?,?,?,?,?);";
		$objDataCash	= $this->Bd_Model->executeRender(
			$query,
			[APP_USERADMIN, $tocken, APP_COMPANY, $authorization, $fechaNow, $fechaBefore, 0, "-1",0]
		);

		$query			= "CALL pr_box_get_report_output_cash(?,?,?,?,?,?,?,?,?);";
		$objDataCashOut	= $this->Bd_Model->executeRender(
			$query,
			[APP_USERADMIN, $tocken, APP_COMPANY, $authorization, $fechaNow, $fechaBefore, 0, "-1",0]
		);


		if (isset($objData))
			$objDataResult["objDetail"]					= $objData;
		else
			$objDataResult["objDetail"]					= NULL;


		if (isset($objDataSales))
			$objDataResult["objSales"]					= $objDataSales;
		else
			$objDataResult["objSales"]					= NULL;

		if (isset($objDataSalesCredito))
			$objDataResult["objSalesCredito"]			= $objDataSalesCredito;
		else
			$objDataResult["objSalesCredito"]			= NULL;


		if (isset($objDataCash))
			$objDataResult["objCash"]					= $objDataCash;
		else
			$objDataResult["objCash"]					= NULL;

		if (isset($objDataCashOut))
			$objDataResult["objCashOut"]				= $objDataCashOut;
		else
			$objDataResult["objCashOut"]				= NULL;

		$params_["message"]							= str_replace(" 00:00:00", "", $fechaNow) . " " . $versionTest . " CAJA : " . $objCompany->name . " 3/4";
		$objDataResult["objCompany"] 				= $objCompany;
		$objDataResult["objLogo"] 					= $objParameter;
		$objDataResult["startOn"] 					= $fechaNow;
		$objDataResult["endOn"] 					= $fechaBefore;
		$objDataResult["objFirma"] 					= "{companyID:" .  ",branchID:" .  ",userID:" . ",fechaID:" . date('Y-m-d H:i:s') . ",reportID:" . "pr_cxc_get_report_customer_credit" . ",ip:" . $this->request->getIPAddress() . ",sessionID:" . ",agenteID:" . $this->request->getUserAgent()->getAgentString() . ",lastActivity:" .  /*inicio last_activity */ "activity" /*fin last_activity*/ . "}";
		$objDataResult["objFirmaEncription"] 		= md5($objDataResult["objFirma"]);

		$body3  				= /*--inicio view*/ view('app_box_report/share/view_a_disemp', $objDataResult);
		$subject3 				= $params_["message"];


		//Calcular el monto total
		$montoTotal = 0;
		//Abonos
		if ($objDataResult["objDetail"] != null) {
			$objTempoDetail 	= array_filter($objDataResult["objDetail"], function ($var) {
				if (strtoupper($var["moneda"]) == "CORDOBA")
					return true;
			});
			$montoTotal = $montoTotal + array_sum(array_column($objTempoDetail, 'montoTotal'));
		}

		//Ventas de Contado
		if ($objDataResult["objSales"] != null) {
			$objTempoDetail 	= array_filter($objDataResult["objSales"], function ($var) {
				if (strtoupper($var["currencyName"]) == "CORDOBA")
					return true;
			});
			$montoTotal = $montoTotal + array_sum(array_column($objTempoDetail, 'totalDocument'));
		}

		//Ventas de Credito Prima
		if ($objDataResult["objSalesCredito"] != null) {
			$objTempoDetail 	= array_filter($objDataResult["objSalesCredito"], function ($var) {
				if (strtoupper($var["currencyName"]) == "CORDOBA")
					return true;
			});
			$montoTotal = $montoTotal + array_sum(array_column($objTempoDetail, 'receiptAmount'));
		}

		//Ingreos de Caja
		if ($objDataResult["objCash"] != null) {
			$objTempoDetail 	= array_filter($objDataResult["objCash"], function ($var) {
				if (strtoupper($var["moneda"]) == "CORDOBA")
					return true;
			});
			$montoTotal = $montoTotal + array_sum(array_column($objTempoDetail, 'montoTransaccion'));
		}

		//Salida de Caja
		if ($objDataResult["objCashOut"] != null) {
			$objTempoDetail 	= array_filter($objDataResult["objCashOut"], function ($var) {
				if (strtoupper($var["moneda"]) == "CORDOBA")
					return true;
			});
			$montoTotal = $montoTotal - array_sum(array_column($objTempoDetail, 'montoTransaccion'));
		}
		$objDataResult["mensaje"] 		= "Monto en caja: " . $montoTotal;





		/////////////////////////////////////////////
		/////////////////////////////////////////////
		/////////////////////////////////////////////
		//Enviar Correos
		/////////////////////////////////////////////
		/////////////////////////////////////////////
		/////////////////////////////////////////////
		//Un solo correo al propietario con copia oculta al administrador de posme
		$resultSend01 = $this->core_web_email->queueEmail($companyID, $parameterEmail, $subject3, $body3, array("bcc" => EMAIL_APP_COPY), "app_notification::file_job_send_report_daly_reprote_de_caja");
		echo "*****************************<br/>";
		echo "correo: " . ($resultSend01 ? "encolado/enviado" : "no enviado") . "<br/>";
		echo "*****************************<br/>";



		/////////////////////////////////////////////
		/////////////////////////////////////////////
		/////////////////////////////////////////////
		//Enviar Whatsapp
		/////////////////////////////////////////////
		/////////////////////////////////////////////
		/////////////////////////////////////////////
		if ($this->core_web_whatsap->validSendMessage(APP_COMPANY)) {
			//Destino vacio = dueño del comercio (WHATSAP_CURRENT_PROPIETARY_COMMERSE)
			$this->core_web_whatsap->queueWhatsappMessage(APP_COMPANY, "", $objDataResult["mensaje"], "evolution", [], "file_job_send_report_daly_reprote_de_caja");
		}

		return view('core_template/close'); //--finview-r

	}
	//mandar reporte de detalle de ventas
	function file_job_send_report_daly_reprote_de_detalle_de_ventas($companyID = "")
	{
		ini_set('max_execution_time', 0);
		$companyID 		= helper_SegmentsByIndex($this->uri->getSegments(), 1, $companyID);
		$versionTest 	= ":007:";

		//Obtener parametros
		$parameterEmail = $this->core_web_parameter->getParameter("CORE_PROPIETARY_EMAIL", APP_COMPANY);
		$parameterEmail = $parameterEmail->value;

		$parameterBalance = $this->core_web_parameter->getParameter("CORE_CUST_PRICE_BALANCE", APP_COMPANY);
		$parameterBalance = $parameterBalance->value;

		$parameterLastNotification 		= $this->core_web_parameter->getParameter("CORE_LAST_NOTIFICACION", APP_COMPANY);
		$parameterLastNotificationId 	= $parameterLastNotification->parameterID;
		$parameterLastNotification 		= $parameterLastNotification->value;


		$parameterDaySleep					= $this->core_web_parameter->getParameter("INVOICE_BILLING_DAY_SLEEP", $companyID);
		$parameterDaySleep					= $parameterDaySleep->value;

		$tocken			= '';
		//Obtener compania
		$objCompany 	= $this->Company_Model->get_rowByPK($companyID);
		//Get Logo
		$objParameter	= $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO", $companyID);



		$fechaNowWile  		= \DateTime::createFromFormat('Y-m-d', $parameterLastNotification);  			//ahora		
		$fechaNowWile		= $fechaNowWile->modify('-' . $parameterDaySleep . ' day');


		$fechaBeforeWile  	= \DateTime::createFromFormat('Y-m-d', date("Y-m-d"));
		$fechaBeforeWile	= $fechaBeforeWile->modify('-' . $parameterDaySleep . ' day');





		$fechaNow  		= $fechaNowWile->format("Y-m-d");
		$fechaBefore	= "";
		if (intval($parameterDaySleep) == 0) {
			$fechaBefore	= $fechaBeforeWile->format("Y-m-d 23:59:59");
		} else {
			$fechaBefore	= $fechaBeforeWile->format("Y-m-d");
		}
		echo "Procesando Envio: " . $fechaNow . ", Al " . $fechaBefore . "<br/>";

		//Reporte de Venta
		//
		//////////////////////////////////////////////////
		//////////////////////////////////////////////////
		//Obtener ventas
		$query			= "CALL pr_sales_get_report_sales_detail(?,?,?,?,?,?,?,?,?);";
		$objData		= $this->Bd_Model->executeRender(
			$query,
			[APP_COMPANY, $tocken, APP_USERADMIN, $fechaNow, $fechaBefore, 0, 0,0,'todas']
		);


		if (isset($objData)) {
			$objDataResult["objDetail"]				= $objData;
		} else {
			$objDataResult["objDetail"]				= $objData;
		}



		//parametros de reportes
		$params_["objCompany"]			= $objCompany;
		$params_["objStartOn"]			= str_replace(" 00:00:00", "", $fechaNow);
		$params_["objEndOn"]			= str_replace(" 00:00:00", "", $fechaBefore);
		$params_["objDetail"]			= $objDataResult["objDetail"];

		$params_["message"]			= str_replace(" 00:00:00", "", $fechaNow) . " " . $versionTest . " VENTAS: " . $objCompany->name . " 1/4";
		$params_["title1"]			= "Reporte diario: 002";
		$params_["title2"]			= "Reporte diario: 003";
		$params_["titleParrafo"]	= "Reporte diario: 005";
		$params_["cuerpo"]			= "Reporte diario: 005";

		$params_["sumaryLeft1"]		= "Reporte diario: 005";
		$params_["sumaryLeft2"]		= "Reporte diario: 005";
		$params_["sumaryRight1"]	= "Reporte diario: 005";
		$params_["sumaryRight2"]	= "Reporte diario: 005";

		$params_["sumaryLine001"]	= "Reporte diario: 005";
		$params_["sumaryLine002"]	= "Reporte diario: 004";
		$params_["sumaryLine003"]	= "Reporte diario: 003";
		$params_["sumaryLine004"]	= "Reporte diario: 002";
		$params_["sumaryLine005"]	= "Reporte diario: 001";
		$params_["sumaryLine006"]	= "Reporte diario: 006";
		$params_["objFirma"] 					= "{companyID:" .  ",branchID:" .  ",userID:" . ",fechaID:" . date('Y-m-d H:i:s') . ",reportID:" . "pr_sales_get_report_sales_detail" . ",ip:" . $this->request->getIPAddress() . ",sessionID:" . ",agenteID:" . $this->request->getUserAgent()->getAgentString() . ",lastActivity:" .  /*inicio last_activity */ "activity" /*fin last_activity*/ . "}";
		$params_["objFirmaEncription"] 			= md5($params_["objFirma"]);

		//vista
		$subject1 				= $params_["message"];
		$body1  				= /*--inicio view*/ view('app_sales_report/sales_detail/view_a_disemp_email', $params_); //--finview







		/////////////////////////////////////////////
		/////////////////////////////////////////////
		/////////////////////////////////////////////
		//Enviar Correos
		/////////////////////////////////////////////
		/////////////////////////////////////////////
		/////////////////////////////////////////////
		//Un solo correo al propietario con copia oculta al administrador de posme
		$resultSend01 = $this->core_web_email->queueEmail($companyID, $parameterEmail, $subject1, $body1, array("bcc" => EMAIL_APP_COPY), "app_notification::file_job_send_report_daly_reprote_de_detalle_de_ventas");
		echo "*****************************<br/>";
		echo "correo: " . ($resultSend01 ? "encolado/enviado" : "no enviado") . "<br/>";
		echo "*****************************<br/>";

		return view('core_template/close'); //--finview-r

	}
	//mandar reporte de transacciones regitradas
	function file_job_send_report_daly_reprote_de_tran_registradas($companyID = "")
	{
		ini_set('max_execution_time', 0);
		$companyID 		= helper_SegmentsByIndex($this->uri->getSegments(), 1, $companyID);
		$versionTest 	= ":007:";

		//Obtener parametros
		$parameterEmail = $this->core_web_parameter->getParameter("CORE_PROPIETARY_EMAIL", APP_COMPANY);
		$parameterEmail = $parameterEmail->value;

		$parameterBalance = $this->core_web_parameter->getParameter("CORE_CUST_PRICE_BALANCE", APP_COMPANY);
		$parameterBalance = $parameterBalance->value;

		$parameterLastNotification 		= $this->core_web_parameter->getParameter("CORE_LAST_NOTIFICACION", APP_COMPANY);
		$parameterLastNotificationId 	= $parameterLastNotification->parameterID;
		$parameterLastNotification 		= $parameterLastNotification->value;


		$parameterDaySleep					= $this->core_web_parameter->getParameter("INVOICE_BILLING_DAY_SLEEP", $companyID);
		$parameterDaySleep					= $parameterDaySleep->value;

		$tocken			= '';
		//Obtener compania
		$objCompany 	= $this->Company_Model->get_rowByPK($companyID);
		//Get Logo
		$objParameter	= $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO", $companyID);



		$fechaNowWile  		= \DateTime::createFromFormat('Y-m-d', $parameterLastNotification);  			//ahora		
		$fechaNowWile		= $fechaNowWile->modify('-' . $parameterDaySleep . ' day');


		$fechaBeforeWile  	= \DateTime::createFromFormat('Y-m-d', date("Y-m-d"));
		$fechaBeforeWile	= $fechaBeforeWile->modify('-' . $parameterDaySleep . ' day');





		$fechaNow  		= $fechaNowWile->format("Y-m-d");
		$fechaBefore	= "";
		if (intval($parameterDaySleep) == 0) {
			$fechaBefore	= $fechaBeforeWile->format("Y-m-d 23:59:59");
		} else {
			$fechaBefore	= $fechaBeforeWile->format("Y-m-d");
		}
		echo "Procesando Envio: " . $fechaNow . ", Al " . $fechaBefore . "<br/>";



		//Reporte de Transacciones Anuladas
		//
		//////////////////////////////////////////////////
		//////////////////////////////////////////////////	
		$params_["message"]			= str_replace(" 00:00:00", "", $fechaNow) . " " . $versionTest . " T-ANULADAS - REGISTRADAS: " . $objCompany->name . " 4/4";

		$query			= "CALL pr_transaction_report_registradas_anuladas(?,?,?,?,?);";
		$objData		= $this->Bd_Model->executeRender(
			$query,
			[APP_COMPANY, $tocken, APP_USERADMIN, $fechaNow, $fechaBefore]
		);


		if (isset($objData)) {
			$objDataResult["objDetail"]				= $objData;
		} else {
			$objDataResult["objDetail"]				= $objData;
		}

		$params_["objCompany"]			= $objCompany;
		$params_["objStartOn"]			= str_replace(" 00:00:00", "", $fechaNow);
		$params_["objEndOn"]			= str_replace(" 00:00:00", "", $fechaBefore);
		$params_["objDetail"]			= $objDataResult["objDetail"];
		$params_["objFirma"] 			= "{companyID:" .  ",branchID:" .  ",userID:" . ",fechaID:" . date('Y-m-d H:i:s') . ",reportID:" . "pr_transaction_report_registradas_anuladas" . ",ip:" . $this->request->getIPAddress() . ",sessionID:" . ",agenteID:" . $this->request->getUserAgent()->getAgentString() . ",lastActivity:" .  /*inicio last_activity */ "activity" /*fin last_activity*/ . "}";
		$params_["objFirmaEncription"] 	= md5($params_["objFirma"]);


		$body4 							= /*--inicio view*/ view('app_sales_report/transaction_anuladas/view_a_disemp_email', $params_); //--finview
		$subject4 						= $params_["message"];






		/////////////////////////////////////////////
		/////////////////////////////////////////////
		/////////////////////////////////////////////
		//Enviar Correos
		/////////////////////////////////////////////
		/////////////////////////////////////////////
		/////////////////////////////////////////////
		//Un solo correo al propietario con copia oculta al administrador de posme
		$resultSend01 = $this->core_web_email->queueEmail($companyID, $parameterEmail, $subject4, $body4, array("bcc" => EMAIL_APP_COPY), "app_notification::file_job_send_report_daly_reprote_de_tran_registradas");
		echo "*****************************<br/>";
		echo "correo: " . ($resultSend01 ? "encolado/enviado" : "no enviado") . "<br/>";
		echo "*****************************<br/>";







		return view('core_template/close'); //--finview-r

	}
	//mandar reporte de compras
	function file_job_send_report_daly_reprote_de_compras($companyID = "")
	{
		ini_set('max_execution_time', 0);
		$companyID 		= helper_SegmentsByIndex($this->uri->getSegments(), 1, $companyID);
		$versionTest 	= ":007:";

		//Obtener parametros
		$parameterEmail = $this->core_web_parameter->getParameter("CORE_PROPIETARY_EMAIL", APP_COMPANY);
		$parameterEmail = $parameterEmail->value;

		$parameterBalance = $this->core_web_parameter->getParameter("CORE_CUST_PRICE_BALANCE", APP_COMPANY);
		$parameterBalance = $parameterBalance->value;

		$parameterLastNotification 		= $this->core_web_parameter->getParameter("CORE_LAST_NOTIFICACION", APP_COMPANY);
		$parameterLastNotificationId 	= $parameterLastNotification->parameterID;
		$parameterLastNotification 		= $parameterLastNotification->value;


		$parameterDaySleep					= $this->core_web_parameter->getParameter("INVOICE_BILLING_DAY_SLEEP", $companyID);
		$parameterDaySleep					= $parameterDaySleep->value;

		$tocken			= '';
		//Obtener compania
		$objCompany 	= $this->Company_Model->get_rowByPK($companyID);
		//Get Logo
		$objParameter	= $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO", $companyID);



		$fechaNowWile  		= \DateTime::createFromFormat('Y-m-d', $parameterLastNotification);  			//ahora		
		$fechaNowWile		= $fechaNowWile->modify('-' . $parameterDaySleep . ' day');


		$fechaBeforeWile  	= \DateTime::createFromFormat('Y-m-d', date("Y-m-d"));
		$fechaBeforeWile	= $fechaBeforeWile->modify('-' . $parameterDaySleep . ' day');





		$fechaNow  		= $fechaNowWile->format("Y-m-d");
		$fechaBefore	= "";
		if (intval($parameterDaySleep) == 0) {
			$fechaBefore	= $fechaBeforeWile->format("Y-m-d 23:59:59");
		} else {
			$fechaBefore	= $fechaBeforeWile->format("Y-m-d");
		}
		echo "Procesando Envio: " . $fechaNow . ", Al " . $fechaBefore . "<br/>";



		//Reporte de Buy
		//
		//////////////////////////////////////////////////
		//////////////////////////////////////////////////
		//Obtener Resument por transaccin
		$query			= "CALL pr_notification_buy(?,?,?,?,?);";
		$objData		= $this->Bd_Model->executeRender(
			$query,
			[APP_COMPANY, $tocken, APP_USERADMIN, $fechaNow, $fechaBefore]
		);


		if (isset($objData)) {
			$objDataResultBy["objDetail"]				= $objData;
		} else {
			$objDataResultBy["objDetail"]				= $objData;
		}



		//parametros de reportes
		$params_["objCompany"]			= $objCompany;
		$params_["objStartOn"]			= str_replace(" 00:00:00", "", $fechaNow);
		$params_["objEndOn"]			= str_replace(" 00:00:00", "", $fechaBefore);
		$params_["objDetail"]			= $objDataResultBy["objDetail"];

		$params_["message"]						= str_replace(" 00:00:00", "", $fechaNow) . " " . $versionTest . " RESUMEN DE TRANSACCION: " . $objCompany->name . " 2/4";
		$params_["objFirma"] 					= "{companyID:" .  ",branchID:" .  ",userID:" . ",fechaID:" . date('Y-m-d H:i:s') . ",reportID:" . "pr_sales_get_report_sales_detail" . ",ip:" . $this->request->getIPAddress() . ",sessionID:" . ",agenteID:" . $this->request->getUserAgent()->getAgentString() . ",lastActivity:" .  /*inicio last_activity */ "activity" /*fin last_activity*/ . "}";
		$params_["objFirmaEncription"] 			= md5($params_["objFirma"]);

		//vista
		$subject2 			= $params_["message"];
		$body2  			= /*--inicio view*/ view('app_notification/report_buy/view_a_disemp_email', $params_); //--finview		






		/////////////////////////////////////////////
		/////////////////////////////////////////////
		/////////////////////////////////////////////
		//Enviar Correos
		/////////////////////////////////////////////
		/////////////////////////////////////////////
		/////////////////////////////////////////////
		//Un solo correo al propietario con copia oculta al administrador de posme
		$resultSend01 = $this->core_web_email->queueEmail($companyID, $parameterEmail, $subject2, $body2, array("bcc" => EMAIL_APP_COPY), "app_notification::file_job_send_report_daly_reprote_de_compras");
		echo "*****************************<br/>";
		echo "correo: " . ($resultSend01 ? "encolado/enviado" : "no enviado") . "<br/>";
		echo "*****************************<br/>";

		return view('core_template/close'); //--finview-r

	}
	//mandar informe de moniotores de caja
	function file_monitory_cash_box($companyID = "")
	{
		ini_set('max_execution_time', 0);
		$companyID 		= helper_SegmentsByIndex($this->uri->getSegments(), 1, $companyID);
		$versionTest 	= ":007:";

		//Obtener parametros
		$parameterEmail 		= $this->core_web_parameter->getParameter("CORE_PROPIETARY_EMAIL", APP_COMPANY);
		$parameterEmail 		= $parameterEmail->value;

		$parameterAmountCash 	= $this->core_web_parameter->getParameter("INVOICE_BILLING_BOX_MAX_AMOUNT", APP_COMPANY);
		$parameterAmountCash 	= $parameterAmountCash->value;

		$tocken			= '';
		//Obtener compania
		$objCompany 	= $this->Company_Model->get_rowByPK($companyID);
		//Get Logo
		$objParameter	= $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO", $companyID);


		$fechaStart 	= \DateTime::createFromFormat('Y-m-d', date("Y-m-d"));
		$fechaStart		= $fechaStart->modify('-0 day');
		$fechaStart		= $fechaStart->format("Y-m-d 00:00:00");

		$fechaEnd  		= \DateTime::createFromFormat('Y-m-d', date("Y-m-d"));
		$fechaEnd		= $fechaEnd->modify('-0 day');
		$fechaEnd		= $fechaEnd->format("Y-m-d 23:59:59");


		echo "Procesando Envio: " . $fechaStart . ", Al " . $fechaEnd . "<br/>";
		//Reporte de Caja
		//
		//////////////////////////////////////////////////
		//////////////////////////////////////////////////		
		$authorization		= 0;
		$query			= "CALL pr_box_get_report_abonos(?,?,?,?,?,?,?,?);";
		$objData		= $this->Bd_Model->executeRender(
			$query,
			[APP_USERADMIN, $tocken, APP_COMPANY, $authorization, $fechaStart, $fechaEnd, 0,0]
		);
		//Get Datos de Facturacion				
		$query			= "CALL pr_sales_get_report_sales_summary(?,?,?,?,?,?,?,?,?,?,?);";
		$objDataSales	= $this->Bd_Model->executeRender(
			$query,
			[APP_COMPANY, $tocken, APP_USERADMIN, $fechaStart, $fechaEnd, 0, "-1", 0,0,0,0]
		);

		$query					= "CALL pr_sales_get_report_sales_summary_credit(?,?,?,?,?,?,?,?);";
		$objDataSalesCredito	= $this->Bd_Model->executeRender(
			$query,
			[$companyID, $tocken, APP_USERADMIN, $fechaStart, $fechaEnd, 0, "-1",0]
		);


		//Get Datos de Entrada de Efectivo y Salida				
		$query			= "CALL pr_box_get_report_input_cash(?,?,?,?,?,?,?,?,?);";
		$objDataCash	= $this->Bd_Model->executeRender(
			$query,
			[APP_USERADMIN, $tocken, APP_COMPANY, $authorization, $fechaStart, $fechaEnd, 0, "-1",0]
		);

		$query			= "CALL pr_box_get_report_output_cash(?,?,?,?,?,?,?,?,?);";
		$objDataCashOut	= $this->Bd_Model->executeRender(
			$query,
			[APP_USERADMIN, $tocken, APP_COMPANY, $authorization, $fechaStart, $fechaEnd, 0, "-1",0]
		);


		if (isset($objData))
			$objDataResult["objDetail"]					= $objData;
		else
			$objDataResult["objDetail"]					= NULL;


		if (isset($objDataSales))
			$objDataResult["objSales"]					= $objDataSales;
		else
			$objDataResult["objSales"]					= NULL;

		if (isset($objDataSalesCredito))
			$objDataResult["objSalesCredito"]			= $objDataSalesCredito;
		else
			$objDataResult["objSalesCredito"]			= NULL;


		if (isset($objDataCash))
			$objDataResult["objCash"]					= $objDataCash;
		else
			$objDataResult["objCash"]					= NULL;

		if (isset($objDataCashOut))
			$objDataResult["objCashOut"]				= $objDataCashOut;
		else
			$objDataResult["objCashOut"]				= NULL;


		$montoTotal = 0;

		//Abonos
		if ($objDataResult["objDetail"] != null) {
			$objTempoDetail 	= array_filter($objDataResult["objDetail"], function ($var) {
				if (strtoupper($var["moneda"]) == "CORDOBA")
					return true;
			});
			$montoTotal = $montoTotal + array_sum(array_column($objTempoDetail, 'montoTotal'));
		}

		//Ventas de Contado
		if ($objDataResult["objSales"] != null) {
			$objTempoDetail 	= array_filter($objDataResult["objSales"], function ($var) {
				if (strtoupper($var["currencyName"]) == "CORDOBA")
					return true;
			});
			$montoTotal = $montoTotal + array_sum(array_column($objTempoDetail, 'totalDocument'));
		}

		//Ventas de Credito Prima
		if ($objDataResult["objSalesCredito"] != null) {
			$objTempoDetail 	= array_filter($objDataResult["objSalesCredito"], function ($var) {
				if (strtoupper($var["currencyName"]) == "CORDOBA")
					return true;
			});
			$montoTotal = $montoTotal + array_sum(array_column($objTempoDetail, 'receiptAmount'));
		}

		//Ingreos de Caja
		if ($objDataResult["objCash"] != null) {
			$objTempoDetail 	= array_filter($objDataResult["objCash"], function ($var) {
				if (strtoupper($var["moneda"]) == "CORDOBA")
					return true;
			});
			$montoTotal = $montoTotal + array_sum(array_column($objTempoDetail, 'montoTransaccion'));
		}

		//Salida de Caja
		if ($objDataResult["objCashOut"] != null) {
			$objTempoDetail 	= array_filter($objDataResult["objCashOut"], function ($var) {
				if (strtoupper($var["moneda"]) == "CORDOBA")
					return true;
			});
			$montoTotal = $montoTotal - array_sum(array_column($objTempoDetail, 'montoTransaccion'));
		}


		$params_["message"]							= str_replace(" 00:00:00", "", $fechaStart) . " " . $versionTest . " CAJA : " . $objCompany->name . " 3/4";
		$objDataResult["mensaje"] 					= "Monto en caja: " . $montoTotal;
		$objDataResult["objCompany"] 				= $objCompany;
		$objDataResult["objLogo"] 					= $objParameter;
		$objDataResult["startOn"] 					= $fechaStart;
		$objDataResult["endOn"] 					= $fechaEnd;
		$objDataResult["objFirma"] 					= "{companyID:" .  ",branchID:" .  ",userID:" . ",fechaID:" . date('Y-m-d H:i:s') . ",reportID:" . "pr_cxc_get_report_customer_credit" . ",ip:" . $this->request->getIPAddress() . ",sessionID:" . ",agenteID:" . $this->request->getUserAgent()->getAgentString() . ",lastActivity:" .  /*inicio last_activity */ "activity" /*fin last_activity*/ . "}";
		$objDataResult["objFirmaEncription"] 		= md5($objDataResult["objFirma"]);
		$body3  				= /*--inicio view*/ view('core_template/email_notificacion', $objDataResult);
		$subject3 				= $params_["message"];




		if ($parameterAmountCash < $montoTotal &&  ($parameterAmountCash != 0)) {
			/////////////////////////////////////////////
			/////////////////////////////////////////////
			/////////////////////////////////////////////
			//Enviar Correos
			/////////////////////////////////////////////
			/////////////////////////////////////////////
			/////////////////////////////////////////////
			$resultSend01 = $this->core_web_email->queueEmail($companyID, $parameterEmail, $subject3, $body3, array(), "app_notification::file_monitory_cash_box");
			echo "*****************************<br/>";
			echo "correo: " . ($resultSend01 ? "encolado/enviado" : "no enviado") . "<br/>";
			echo "*****************************<br/>";

			/////////////////////////////////////////////
			/////////////////////////////////////////////
			/////////////////////////////////////////////
			//Enviar Whatsapp
			/////////////////////////////////////////////
			/////////////////////////////////////////////
			/////////////////////////////////////////////
			if ($this->core_web_whatsap->validSendMessage(APP_COMPANY)) {
				//Destino vacio = dueño del comercio (WHATSAP_CURRENT_PROPIETARY_COMMERSE)
				$this->core_web_whatsap->queueWhatsappMessage(APP_COMPANY, "", $objDataResult["mensaje"], "evolution", [], "file_monitory_cash_box");
			}
		}

		return view('core_template/close'); //--finview-r

	}
	function file_job_send_report_daly_share_sumary_80mm_general()
	{
		try {

			ini_set('max_execution_time', 0);
			$companyID			= 2;
			$branchID			= 2;
			$userID				= 2;
			$tocken				= '';
			$authorization		= "1";

			$viewReport			= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "viewReport"); //--finuri	
			$startOn			= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "startOn"); //--finuri
			$endOn				= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "endOn"); //--finuri		
			$hourOn				= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "hourStart"); //--finuri
			$hourEnd			= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "hourEnd"); //--finuri
			$userIDFilter		= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "userIDFilter"); //--finuri	;
			$format				= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "format"); //--finuri	;


			$format 			= $format ?  $format : "empty";
			$viewReport			= $viewReport ? $viewReport  : "empty";
			$startOn			= $startOn ? $startOn : "empty";
			$endOn				= $endOn ?  $endOn : "empty";
			$hourOn				= $hourOn ?	$hourOn : "00";
			$hourEnd			= $hourEnd ? $hourEnd : "23";
			$userIDFilter		= $userIDFilter ? $userIDFilter : "1";



			//Obtener parametros email del propietario
			$parameterEmail 		= $this->core_web_parameter->getParameter("CORE_PROPIETARY_EMAIL", APP_COMPANY);
			$parameterEmail 		= $parameterEmail->value;

			//Obtener la ultima notificacion
			$parameterLastNotification 		= $this->core_web_parameter->getParameter("CORE_LAST_NOTIFICACION", APP_COMPANY);
			$parameterLastNotificationId 	= $parameterLastNotification->parameterID;
			$parameterLastNotification 		= $parameterLastNotification->value;

			//Obtener el deslizamineto del reprote
			$parameterDaySleep					= $this->core_web_parameter->getParameter("INVOICE_BILLING_DAY_SLEEP", $companyID);
			$parameterDaySleep					= $parameterDaySleep->value;


			//Obtener la fecha inicial y fecha final del reporte
			$fechaNowWile  		= \DateTime::createFromFormat('Y-m-d', $parameterLastNotification);  			//ahora		
			$fechaNowWile		= $fechaNowWile->modify('+' . $parameterDaySleep . ' day');
			$fechaNow			= $fechaNowWile->format("Y-m-d");

			$fechaDate				= date('Y-m-d');
			$fechaActual			= \DateTime::createFromFormat('Y-m-d', $fechaDate);
			$fechaActual			= $fechaActual->modify('-' . $parameterDaySleep . ' day');
			$fechaBefore			= $fechaActual->format("Y-m-d") . " 23:59:59";

			if ($fechaActual < $fechaNowWile) {
				$fechaActual			= $fechaActual->modify('+' . $parameterDaySleep . ' day');
				$fechaBefore			= $fechaActual->format("Y-m-d") . " 23:59:59";
			}


			//Es el repoete de pantalla
			if ($format == "pdf") {
				$fechaNow		= $startOn . " " . $hourOn . ":00:00";
				$fechaBefore	= $endOn . " " . $hourEnd . ":59:59";
			}
			//Es el envio de correo automatico
			else {

				$fechaBeforeWile  				= \DateTime::createFromFormat('Y-m-d', $fechaDate);
				$dataNewParameter 				= array();
				$fechaBeforeWile				= $fechaBeforeWile->modify('-' . $parameterDaySleep . ' day');
				$dataNewParameter["value"] 		= $fechaBeforeWile->format("Y-m-d");
				$this->Company_Parameter_Model->update_app_posme($companyID, $parameterLastNotificationId, $dataNewParameter);
			}



			//Procesar reporte			
			$obUserModel	= $this->User_Model->get_rowByPK($companyID, $branchID, $userIDFilter);
			$companyID 		= $companyID;
			$objComponent	= $this->core_web_tools->getComponentIDBy_ComponentName("tb_company");
			$objParameter	= $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO", $companyID);
			$objCompany 	= $this->Company_Model->get_rowByPK($companyID);


			$query				= "CALL pr_box_get_report_closed(?,?,?,?,?,?,?);";
			if ($objCompany->type == "galmcuts")
				$query			= "CALL pr_box_get_report_closed_glamcuts(?,?,?,?,?,?,?);";
			if ($objCompany->type == "gym_power_house")
				$query			= "CALL pr_box_get_report_closed_gym(?,?,?,?,?,?,?);";
			if ($objCompany->type == "distrito4199")
				$query			= "CALL pr_box_get_report_closed_distrito4199(?,?,?,?,?,?,?);";


			
			$objData		= $this->Bd_Model->executeRender(
				$query,
				[$userID, $tocken, $companyID, $authorization, $fechaNow, $fechaBefore, $userIDFilter]
			);

			if (isset($objData))
				$objDataResult["objDetail"]					= $objData;
			else
				$objDataResult["objDetail"]					= NULL;



			//parametros de reportes
			$params_["objCompany"]					= $objCompany;
			$params_["objStartOn"]					= str_replace(" 00:00:00", "", $fechaNow);
			$params_["startOn"]						= str_replace(" 00:00:00", "", $fechaNow);
			$params_["objEndOn"]					= str_replace(" 00:00:00", "", $fechaBefore);
			$params_["endOn"]						= str_replace(" 00:00:00", "", $fechaBefore);
			$params_["dateCurrent"]					= date("Y-m-d H:i:s");
			$params_["obUserModel"]					= $obUserModel;
			$params_["objDetail"]					= $objDataResult["objDetail"];
			$params_["objLogo"]						= $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO", $companyID);
			$params_["message"]						= str_replace(" 00:00:00", "", $fechaNow) . " CIERRE DE CAJA: " . $objCompany->name . " ";
			$params_["objFirma"] 					= "{companyID:" .  ",branchID:" .  ",userID:" . ",fechaID:" . date('Y-m-d H:i:s') . ",reportID:" . "pr_box_get_report_closed" . ",ip:" . $this->request->getIPAddress() . ",sessionID:" . ",agenteID:" . $this->request->getUserAgent()->getAgentString() . ",lastActivity:" .  /*inicio last_activity */ "activity" /*fin last_activity*/ . "}";
			$params_["objFirmaEncription"] 			= md5($params_["objFirma"]);
			$subject								= $params_["message"];
			$html  									= /*--inicio view*/ view('app_box_report/share_summary_80mm_general/view_a_disemp', $params_); //--finview

			if ($format != "pdf") {

				echo $html;

				//Ruta del logo para adjuntarlo como imagen embebida (CID)
				$logoPath = PATH_FILE_OF_APP_ROOT . '/img/logos/' . $params_["objLogo"]->value;

				//enviar correo (propietario + copia oculta): el marcador del logo se cambia por el CID real al enviar
				$params_["logoCID"]	= file_exists($logoPath) ? \App\Libraries\core_web_email::CID_LOGO : '';
				$optionsEmail		= array("bcc" => EMAIL_APP_COPY);
				if ($params_["logoCID"] != '')
					$optionsEmail["inline"] = array(array("path" => $logoPath, "placeholder" => \App\Libraries\core_web_email::CID_LOGO));
				$htmlEmail = /*--inicio view*/ view('app_box_report/share_summary_80mm_general/view_a_disemp', $params_); //--finview
				$this->core_web_email->queueEmail($companyID, $parameterEmail, $subject, $htmlEmail, $optionsEmail, "app_notification::share_sumary_80mm_general");
			}
			else 
			{
				$this->dompdf->loadHTML($html);
				$this->dompdf->render();
				$objParameterShowLinkDownload	= $this->core_web_parameter->getParameter("CORE_SHOW_LINK_DOWNOAD", $companyID);
				$objParameterShowLinkDownload	= $objParameterShowLinkDownload->value;
				$objParameterShowDownloadPreview	= $this->core_web_parameter->getParameter("CORE_SHOW_DOWNLOAD_PREVIEW", $companyID);
				$objParameterShowDownloadPreview	= $objParameterShowDownloadPreview->value;
				$objParameterShowDownloadPreview	= $objParameterShowDownloadPreview == "true" ? true : false;

				$fileNamePut = "caja_0_" . date("dmYhis") . ".pdf";
				$path        = "./resource/file_company/company_" . $companyID . "/component_48/component_item_0/" . $fileNamePut;

				//Crear la Carpeta para almacenar los Archivos del Documento
				$documentoPath = PATH_FILE_OF_APP."/company_".$companyID."/component_48/component_item_0";							
				if (!file_exists($documentoPath))
				{
					mkdir($documentoPath, 0755, true);
					chmod($documentoPath, 0755);
				}
				
				
				file_put_contents($path, $this->dompdf->output());
				chmod($path, 644);

				if ($objParameterShowLinkDownload == "true") {
					echo "<a href='" . base_url() . "/resource/file_company/company_" . $companyID . "/component_48/component_item_0/" . $fileNamePut . "'>download caja</a>";
				} else {
					//visualizar
					$this->dompdf->stream("file.pdf ", ['Attachment' => $objParameterShowDownloadPreview]);
					exit;
				}
			}
		} catch (\Exception $ex) {
			exit($ex->getMessage());
		}
	}
	//mandar informe de moniotores de caja
	function file_next_date($companyID = "")
	{
		ini_set('max_execution_time', 0);
		$companyID 		= helper_SegmentsByIndex($this->uri->getSegments(), 1, $companyID);


		$parameterLastNotification 		= $this->core_web_parameter->getParameter("CORE_LAST_NOTIFICACION", APP_COMPANY);
		$parameterLastNotificationId 	= $parameterLastNotification->parameterID;
		$parameterLastNotification 		= $parameterLastNotification->value;



		$parameterDaySleep					= $this->core_web_parameter->getParameter("INVOICE_BILLING_DAY_SLEEP", $companyID);
		$parameterDaySleep					= $parameterDaySleep->value;



		$fechaBeforeWile  				= \DateTime::createFromFormat('Y-m-d', $parameterLastNotification);
		$dataNewParameter 				= array();
		$fechaBeforeWile				= $fechaBeforeWile->modify('+' . $parameterDaySleep . ' day');
		$dataNewParameter["value"] 		= $fechaBeforeWile->format("Y-m-d");
		//$this->Company_Parameter_Model->update_app_posme($companyID,$parameterLastNotificationId,$dataNewParameter);	
		return view('core_template/close'); //--finview-r

	}
	//job o proceso que me permite cancelar las facturas con balances 0 a 0.2
	function file_job_process_customer_credit_document_to_cancel($companyID = "")
	{
		$companyID 						= helper_SegmentsByIndex($this->uri->getSegments(), 1, $companyID);
		$objListCustomerCreditDocument 	= $this->Customer_Credit_Document_Model->get_rowByBalanceBetweenCeroAndCeroPuntoCinco($companyID);

		$parameterCancelCuota 		= $this->core_web_parameter->getParameter("SHARE_CANCEL", APP_COMPANY);
		$parameterCancelCuota 		= $parameterCancelCuota->value;

		$parameterCancelDocumento 		= $this->core_web_parameter->getParameter("SHARE_DOCUMENT_CANCEL", APP_COMPANY);
		$parameterCancelDocumento 		= $parameterCancelDocumento->value;


		//recorarer lista de documentos
		if ($objListCustomerCreditDocument) {

			foreach ($objListCustomerCreditDocument as $objCustomCreditDocument) {
				$objCustomCreditAmoritization = $this->Customer_Credit_Amortization_Model->get_rowByCreditDocumentAndBalanceMinim($objCustomCreditDocument->customerCreditDocumentID);
				if ($objCustomCreditAmoritization) {

					if (count($objCustomCreditAmoritization) == 1) {

						//recorrar lista de cuotas de amortizacion
						foreach ($objCustomCreditAmoritization as $i) {
							$data 					= null;
							$data["remaining"] 		= 0;
							$data["statusID"] 		= $parameterCancelCuota;
							$this->Customer_Credit_Amortization_Model->update_app_posme($i->creditAmortizationID, $data);


							$data 					= null;
							$data["balance"] 		= 0;
							$data["statusID"] 		= $parameterCancelDocumento;
							$this->Customer_Credit_Document_Model->update_app_posme($objCustomCreditDocument->customerCreditDocumentID, $data);
						}
					}
				}
			}
		}


		return view('core_template/close'); //--finview-r

	}
	
	
	
	
	
	/********************************************/
	/********************************************/
	/********************************************/
	///NOTIFICACIONES PERSONALIZADAS 
	/********************************************/
	/********************************************/
	/********************************************/
	function sendWhatsappGlobalProCompraFrecuency1HorasDespues()
	{

		$objNotificar = $this->Transaction_Master_Detail_Model->GlobalPro_get_Notification_Compra_1HoraDespues();
		if ($objNotificar)
			foreach ($objNotificar as $i) {
				echo clearNumero($i->Destino) . "---" . $i->Mensaje . "</br></br>";

				$this->core_web_whatsap->queueWhatsappMessage(APP_COMPANY, $i->Destino, replaceSimbol($i->Mensaje), "liveconnect", [], "sendWhatsappGlobalProCompraFrecuency1HorasDespues");
			}

		echo "SUCCESS";
	}
	function sendWhatsappGlobalProCompraFrecuency1Meses()
	{

		$objNotificar = $this->Transaction_Master_Detail_Model->GlobalPro_get_Notification_Compra_1Meses();
		if ($objNotificar)
			foreach ($objNotificar as $i) {
				echo clearNumero($i->Destino) . "---" . $i->Mensaje . "</br></br>";
				$this->core_web_whatsap->queueWhatsappMessage(APP_COMPANY, $i->Destino, replaceSimbol($i->Mensaje), "liveconnect", [], "sendWhatsappGlobalProCompraFrecuency1Meses");
			}

		echo "SUCCESS";
	}
	function sendWhatsappGlobalProLaptopMenorA14400Frecuency7Meses()
	{

		$objNotificar = $this->Transaction_Master_Detail_Model->GlobalPro_get_Notification_LaptopMenorA14400_7Meses();
		if ($objNotificar)
			foreach ($objNotificar as $i) {
				echo clearNumero($i->Destino) . "---" . $i->Mensaje . "</br></br>";
				$this->core_web_whatsap->queueWhatsappMessage(APP_COMPANY, $i->Destino, replaceSimbol($i->Mensaje), "liveconnect", [], "sendWhatsappGlobalProLaptopMenorA14400Frecuency7Meses");
			}

		echo "SUCCESS";
	}
	function sendWhatsappGlobalProLaptopMayoresA14400Frecuency11Meses()
	{

		$objNotificar = $this->Transaction_Master_Detail_Model->GlobalPro_get_Notification_LaptopMayoresA14400_11Meses();
		if ($objNotificar)
			foreach ($objNotificar as $i) {
				echo clearNumero($i->Destino) . "---" . $i->Mensaje . "</br></br>";
				$this->core_web_whatsap->queueWhatsappMessage(APP_COMPANY, $i->Destino, replaceSimbol($i->Mensaje), "liveconnect", [], "sendWhatsappGlobalProLaptopMayoresA14400Frecuency11Meses");
			}

		echo "SUCCESS";
	}
	function sendWhatsappGlobalProCumpleAnnos()
	{

		$objNotificar = $this->Transaction_Master_Detail_Model->GlobalPro_get_Notification_CumpleAnnos();
		if ($objNotificar)
		{
			foreach ($objNotificar as $i) 
			{
				echo clearNumero($i->Destino) . "---" . $i->Mensaje . "</br></br>";
				
				
				//Imagen + texto: el adaptador LiveConnect envia el archivo y luego el texto aparte
				$media = [
					"type"     => "image",
					"url"      => "https://posme.net/v4posme/globalpro/public/resource/img/feliz_cumple.jpeg",
					"fileName" => "feliz_cumple",
					"fileExt"  => "jpeg"
				];
				$this->core_web_whatsap->queueWhatsappMessage(APP_COMPANY, $i->Destino, replaceSimbol($i->Mensaje), "liveconnect", $media, "sendWhatsappGlobalProCumpleAnnos");
				
				
				
			}
		}
		echo "SUCCESS";
	}
	
	
	
	
	function sendEmailAudioElPipeCitas()
	{
		log_message("error", print_r("sendEmailAudioElPipeCitas", true));
		$emailProperty = $this->core_web_parameter->getParameter("CORE_PROPIETARY_EMAIL", APP_COMPANY);
		$emailProperty = $emailProperty->value;
		$objCompany  	= $this->Company_Model->get_rowByPK(APP_COMPANY);

		$objNotificar = $this->Transaction_Master_Detail_Model->AudioElPipe_get_Citas(APP_COMPANY);
		$correos      = array();
		if ($objNotificar)
			foreach ($objNotificar as $i) {
                $detail             = $this->Transaction_Master_Detail_Model->get_rowByTransaction($objCompany->companyID, 19/*transaction id: factura*/,$i->transactionMasterID);

				$i->SiguienteVisita = \DateTime::createFromFormat('Y-m-d H:i:s', $i->SiguienteVisita)->format("Y-m-d h:i A");
				echo "Cita de: " . $i->firstName . " programada para : " . $i->SiguienteVisita . "</br> Enviada a: ".$emailProperty. " [[".$i->Notas."]]"."</br></br>";
				log_message("error", "Cita de: " . $i->firstName . " programada para : " . $i->SiguienteVisita." [[".$i->Notas."]]");

				$params_["objCompany"]      = $objCompany;
				$params_["firstName"]  	    = $i->firstName;
				$params_["hour"]  		    = $i->SiguienteVisita;
				$params_["mensaje"]  	    = "Cita de: " . $i->firstName . " programada para : " . $i->SiguienteVisita ." [[".$i->Notas."]] <br />" ;
				$params_["mensaje"]  	    .= "Con los siguientes detalles a revisar:";
                $params_["mensaje"]         .="<ol style='margin-left:20px'>";
                foreach($detail as $item){
                    $params_["mensaje"]     .= "<li>".$item->itemName."</li>";
                }
                $params_["mensaje"]         .= "</ol>";
				$subject 				    = "Cita de: " . $i->firstName;
				$body  					    = /*--inicio view*/ view('core_template/email_notificacion', $params_); //--finview

				//Un correo por cita; se encolan todos juntos al final
				$correos[]	= array("to" => $emailProperty, "subject" => $subject, "body" => $body);
			}

		if (count($correos) > 0)
			$this->core_web_email->queueEmailBatch(APP_COMPANY, $correos, "app_notification::sendEmailAudioElPipeCitas");

		echo "SUCCESS";
	}
	
	/**
	 * Sube a la cola de WhatsApp de RabbitMQ (RABBITMQ_QUEUE_WHATSAPP) los mensajes armados por un job.
	 * No envia nada: los envia procesarColaWhatsappMasivo (cron cada minuto).
	 * @param array  $chatSend Mensajes: phoneNumber, mensaje, urlImage y opcional provider/templateName/...
	 * @param string $logTag   Etiqueta para el log
	 * @return array {error, message, cola, totalMensajes, totalEncolados}
	 */
	private function encolarWhatsappNotificacion($chatSend, $logTag)
	{
		$resultado = [
			'error'				=> false,
			'message'			=> SUCCESS,
			'cola'				=> '',
			'totalMensajes'		=> count($chatSend),
			'totalEncolados'	=> 0
		];

		if(count($chatSend) <= 0)
			return $resultado;

		try
		{
			$resultado['cola']				= $this->core_web_rabbitmq->getQueueWhatsappNotification(APP_COMPANY);
			$resultado['totalEncolados']	= $this->core_web_rabbitmq->publishBatch(APP_COMPANY, $resultado['cola'], $chatSend);
			log_message('info', $logTag . ' Cola: ' . $resultado['cola'] . ' | Encolados: ' . $resultado['totalEncolados']);
		}
		catch(\Throwable $ex)
		{
			log_message('error', $logTag . ' Error encolando en RabbitMQ: ' . $ex->getMessage());
			$resultado['error']		= true;
			$resultado['message']	= 'Error encolando en RabbitMQ: ' . $ex->getMessage();
		}
		return $resultado;
	}

	function sendWhatsappDiarioMasivePosMeConnectCobranza()
	{
		//Recorrer todos los cobros, 
		$objListCollections = $this->Customer_Credit_Document_Model->get_rowByCobroPorWhatapp(APP_COMPANY);
		if(!$objListCollections)
			return;
		
		if(count($objListCollections) <= 0){			
			return;
		}
		
		$chatSend			= [];
		$pathRemember		= "";
		foreach($objListCollections as $item)
		{			
$rowx 					= array();
$rowx["firstName"] 		= $item->firstName;
$rowx["phoneNumber"] 	= getNumberPhone(clearNumero($item->phoneNumber));
$rowx["mensaje"] 		= "📌/*Mensaje automático de recordatorio de pago*/
(Este mensaje ha sido generado automáticamente por un bot)

👋Un gusto saludarle /*".$item->firstName."*/,
Le recordamos que tiene un saldo pendiente:

🆔/*Codigo de Cliente:*/ ".$item->customerNumber."
💰/*Monto:*/ *".number_format(round($item->total,2),2,'.',',')."* *".$item->simbol."*
🏦/*Bac dolares:*/ 369-721-287

📝/*Concepto:*/ Servicios Informaticos.

⚠️Por favor, le solicitamos realizar el pago a la brevedad para mantener su servicio al día.
🙏Muchas gracias por su atención.
/*Equipo de posMe*/
";
			$rowx["urlImage"] 		= "";
			$rowx["provider"] 		= "evolution";
			$rowx["origen"] 		= "sendWhatsappDiarioMasivePosMeConnectCobranza";
			$chatSend[]				= $rowx;
		}

		//Los mensajes no se envian aqui: se suben a RabbitMQ y los envia procesarColaWhatsappMasivo (cron cada minuto)
		return $this->response->setJSON($this->encolarWhatsappNotificacion($chatSend, '[sendWhatsappDiarioMasivePosMeConnectCobranza]'));


	}
	
	/**
	 * Plantilla de mensaje desde tb_company_page_setting_large (controller app_notification):
	 * primero la del tipo de empresa, luego la de "demo" y si no existe el texto por defecto.
	 * @param string $companyType tb_company.type
	 * @param string $element     Clave de la plantilla
	 * @param string $default
	 * @return string
	 */
	private function getNotificationTemplate($companyType, $element, $default)
	{
		$template = trim((string)getBahavioLargeDB($companyType, "app_notification", $element, ""));
		if($template == "")
			$template = trim((string)getBahavioLargeDB("demo", "app_notification", $element, ""));

		return $template != "" ? $template : $default;
	}

	/**
	 * Recordatorios de WhatsApp de membresias GYM (BOX_ATTENDANCE_SOURCE = MEMBERSHIP). Cron diario.
	 * Tipos: A = pagado hasta entre hoy y hoy + GYM_MEMBERSHIP_REMINDER_DAYS_BEFORE,
	 * B = vencida sin asistencia (hasta GYM_MEMBERSHIP_REMINDER_EXPIRED_MAX_DAYS), C = factura de membresia con saldo vencido.
	 * Un mensaje por destinatario y tipo; anti-duplicado en reference4 de la membresia (FOR UPDATE) dentro de una
	 * transaccion que se revierte si falla el encolado. Los mensajes los envia procesarColaWhatsappMasivo.
	 * Segmentos opcionales de la URL:
	 *  - dryRun       : true = solo devuelve lo que enviaria (no encola ni marca)
	 *  - maxMensajes  : tope de mensajes de esta ejecucion (no supera GYM_MEMBERSHIP_REMINDER_MAX_PER_RUN)
	 *  - templateName : plantilla de Meta (sobrescribe GYM_MEMBERSHIP_REMINDER_META_TEMPLATE)
	 *  - languageCode : idioma de la plantilla de Meta (por defecto es)
	 * Ej: app_notification/sendWhatsappMembershipReminder/dryRun/true/maxMensajes/10
	 * @return \CodeIgniter\HTTP\Response JSON con el resultado
	 */
	//http://localhost/posmev4/app_notification/sendWhatsappMembershipReminder/dryRun/true
	function sendWhatsappMembershipReminder()
	{
		$logTag		= '[sendWhatsappMembershipReminder]';
		$db			= null;
		try
		{
			$companyID		= APP_COMPANY;
			$membership		= $this->core_web_membership;
			log_message('info', $logTag . ' Inicio - companyID: ' . $companyID);

			$respuesta		= [
				'error'				=> false,
				'message'			=> SUCCESS,
				'dryRun'			=> false,
				'cola'				=> '',
				'totalCandidatos'	=> 0,
				'totalMensajes'		=> 0,
				'totalEncolados'	=> 0,
				'omitidos'			=> [],
				'data'				=> []
			];

			if(!$membership->isMembershipSource($companyID))
			{
				$respuesta['message'] = 'LA ASISTENCIA NO ESTA EN MODO MEMBERSHIP, NO SE ENVIAN RECORDATORIOS DE MEMBRESIA';
				return $this->response->setJSON($respuesta);
			}

			$config			= $membership->getReminderConfig($companyID);
			$dryRunUri		= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "dryRun"); //--finuri
			$maxUri			= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "maxMensajes"); //--finuri
			$templateName	= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "templateName"); //--finuri
			$languageCode	= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "languageCode"); //--finuri
			$dryRun			= $config["dryRun"] || $membership->isTrueValue($dryRunUri);
			$maxPerRun		= intval($maxUri) > 0 ? min(intval($maxUri), $config["maxPerRun"]) : $config["maxPerRun"];
			$templateName	= trim((string)$templateName) != "" ? trim((string)$templateName) : $config["metaTemplate"];
			$languageCode	= trim((string)$languageCode) != "" ? trim((string)$languageCode) : "es";
			$respuesta['dryRun'] = $dryRun;

			if(!$config["enabled"] && !$dryRun)
			{
				$respuesta['message'] = 'RECORDATORIOS DE MEMBRESIA DESHABILITADOS (GYM_MEMBERSHIP_REMINDER_ENABLED)';
				return $this->response->setJSON($respuesta);
			}

			//Fecha de la empresa (America/Managua), no la del servidor MySQL
			$hoy = substr(helper_getDate(), 0, 10);
			if(!$membership->isReminderWeekday($hoy, $config["weekdays"]))
			{
				$respuesta['message'] = 'HOY NO ES UN DIA HABILITADO PARA RECORDATORIOS (GYM_MEMBERSHIP_REMINDER_WEEKDAYS)';
				return $this->response->setJSON($respuesta);
			}

			$objCompany		= $this->Company_Model->get_rowByPK($companyID);
			$companyType	= $objCompany ? $objCompany->type : "";
			$companyName	= $objCompany ? $objCompany->name : "";
			$templates		= [];
			foreach([\App\Libraries\core_web_membership::REMINDER_UPCOMING, \App\Libraries\core_web_membership::REMINDER_EXPIRED, \App\Libraries\core_web_membership::REMINDER_OVERDUE] as $kind)
				$templates[$kind] = $this->getNotificationTemplate($companyType, "gymMembershipReminderTemplate_" . $kind, $membership->getDefaultReminderTemplate($kind));

			$candidates						= $membership->getReminderCandidates($companyID, $hoy, $config);
			$groups							= array_slice($candidates["groups"], 0, $maxPerRun);
			$respuesta['totalCandidatos']	= count($candidates["groups"]);
			$respuesta['omitidos']			= $candidates["omitted"];

			log_message('info', $logTag . ' Candidatos: ' . $respuesta['totalCandidatos'] . ' | Tope: ' . $maxPerRun . ' | Omitidos: ' . count($candidates["omitted"]) . ' | dryRun: ' . ($dryRun ? 'SI' : 'NO'));

			//Simulacion: no bloquea, no marca ni encola
			if($dryRun)
			{
				foreach($groups as $group)
					$respuesta['data'][] = $this->buildMembershipReminderPayload($group, $templates, $companyName, $templateName, $languageCode);

				$respuesta['totalMensajes'] = count($respuesta['data']);
				return $this->response->setJSON($respuesta);
			}

			//Marcar (reference4) y encolar en la misma transaccion: si RabbitMQ falla no queda nada marcado
			$db				= db_connect();
			$db->transBegin();
			$markedInRun	= [];
			$chatSend		= [];
			foreach($groups as $group)
			{
				$group = $membership->lockReminderGroup($companyID, $group, $hoy, $config, $markedInRun);
				if(count($group["items"]) <= 0)
					continue;

				$chatSend[] = $this->buildMembershipReminderPayload($group, $templates, $companyName, $templateName, $languageCode);
			}

			$respuesta['totalMensajes']	= count($chatSend);
			$respuesta['data']			= $chatSend;
			if(count($chatSend) <= 0)
			{
				$db->transCommit();
				$respuesta['message'] = 'NO HAY RECORDATORIOS PENDIENTES';
				return $this->response->setJSON($respuesta);
			}

			$encolado = $this->encolarWhatsappNotificacion($chatSend, $logTag);
			if($encolado['error'] || intval($encolado['totalEncolados']) <= 0)
			{
				$db->transRollback();
				$respuesta['error']		= true;
				$respuesta['message']	= $encolado['error'] ? $encolado['message'] : 'NO SE ENCOLO NINGUN MENSAJE';
				$respuesta['cola']		= $encolado['cola'];
				return $this->response->setJSON($respuesta);
			}

			$db->transCommit();
			$respuesta['cola']				= $encolado['cola'];
			$respuesta['totalEncolados']	= $encolado['totalEncolados'];

			log_message('info', $logTag . ' Fin | Cola: ' . $encolado['cola'] . ' | Encolados: ' . $encolado['totalEncolados']);
			return $this->response->setJSON($respuesta);
		}
		catch(\Throwable $ex)
		{
			if($db && $db->transDepth > 0)
				$db->transRollback();

			log_message('error', $logTag . ' ' . $ex->getLine() . ' ' . $ex->getMessage());
			return $this->response->setJSON(array(
				'error'		=> true,
				'message'	=> $ex->getLine() . ' ' . $ex->getMessage()
			));
		}
	}

	/**
	 * Mensaje de la cola de WhatsApp para un grupo de recordatorios de membresia.
	 * Con plantilla de Meta: {{1}} = nombre, {{2}} = codigo de cliente (igual que recordatorio_pago_njgym).
	 * @param array  $group        Grupo de core_web_membership::getReminderCandidates.
	 * @param array  $templates    Plantillas de texto por tipo (A, B, C).
	 * @param string $companyName
	 * @param string $templateName Plantilla de Meta ("" = texto libre).
	 * @param string $languageCode
	 * @return array
	 */
	private function buildMembershipReminderPayload($group, $templates, $companyName, $templateName, $languageCode)
	{
		$memberships = [];
		foreach($group["items"] as $item)
			$memberships[] = $item["transactionNumber"];

		$rowx						= array();
		$rowx["firstName"]			= $group["name"];
		$rowx["customerNumber"]		= $group["customerNumber"];
		$rowx["phoneNumber"]		= $group["phoneNumber"];
		$rowx["kind"]				= $group["kind"];
		$rowx["memberships"]		= $memberships;
		$rowx["mensaje"]			= $this->core_web_membership->renderReminderGroup($group, $templates[$group["kind"]], $companyName);
		$rowx["urlImage"]			= "";
		$rowx["provider"]			= "evolution"; //Masivo de la cola; con templateName procesarColaWhatsappMasivo lo envia por Meta
		$rowx["origen"]				= "sendWhatsappMembershipReminder";

		if(trim((string)$templateName) != "")
		{
			$rowx["mensaje"]		= "";
			$rowx["templateName"]	= $templateName;
			$rowx["languageCode"]	= $languageCode;
			$rowx["bodyParams"]		= [
				$group["name"],
				$group["customerNumber"]
			];
		}

		return $rowx;
	}

	/**
	 * Ejecutor de los CRON jobs de cobranza (pantalla app_collection_cron, libreria core_web_cron_job).
	 * Lo invoca cron-job.org con la URL registrada en el job:
	 *   app_notification/ejecutarJobCron/job/<systemName>/typeJob/<tipos csv>/token/<hex>[/dryRun/true]
	 * El job debe estar ACTIVO, el token y los tipos deben coincidir. La ranura (reference6) y las marcas de
	 * membresia se hacen dentro de una transaccion que se revierte si el encolado falla.
	 * Los mensajes se encolan en la cola de notificaciones; los envia procesarColaWhatsappMasivo.
	 * @return \CodeIgniter\HTTP\Response JSON 200 {error, message, summary:{candidates,queued,skipped}}
	 */
	function ejecutarJobCron()
	{
		$logTag		= '[ejecutarJobCron]';
		$db			= null;
		$result		= null;
		$respuesta	= [
			'error'		=> false,
			'message'	=> SUCCESS,
			'summary'	=> ['candidates' => 0, 'queued' => 0, 'skipped' => 0]
		];
		try
		{
			$systemName	= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "job"); //--finuri
			$typeJob	= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "typeJob"); //--finuri
			$token		= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "token"); //--finuri
			$dryRunUri	= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "dryRun"); //--finuri
			$dryRun		= in_array(strtolower(trim((string)$dryRunUri)), ['true', '1'], true);
			$now		= helper_getDateTime();
			$logTag		= '[ejecutarJobCron][' . $systemName . ']';

			//La transaccion se abre antes de run: el reclamo de la ranura y las marcas de membresia quedan dentro
			if(!$dryRun)
			{
				$db = db_connect();
				$db->transBegin();
			}

			$result					= $this->core_web_cron_job->run(APP_COMPANY, $systemName, $typeJob, $token, $dryRun, $now);
			$respuesta['message']	= $result['message'];
			$respuesta['summary']	= $result['summary'];

			if($result['error'] || !$result['executed'])
			{
				if($db && $db->transDepth > 0)
					$db->transRollback();

				$respuesta['error'] = $result['error'];
				log_message($result['error'] ? 'error' : 'info', $logTag . ' ' . $result['message']);
				return $this->response->setJSON($respuesta);
			}

			if($dryRun)
			{
				$respuesta['dryRun']	= true;
				$respuesta['preview']	= array_slice($result['preview'], 0, 20);
				return $this->response->setJSON($respuesta);
			}

			if(count($result['chatSend']) <= 0)
			{
				$db->transCommit();
				$this->core_web_cron_job->saveRunSummary($result['jobID'], $respuesta['summary'], $now);
				$respuesta['message'] = 'NO HAY MENSAJES PENDIENTES';
				log_message('info', $logTag . ' Sin mensajes | Candidatos: ' . $respuesta['summary']['candidates'] . ' | Omitidos: ' . $respuesta['summary']['skipped']);
				return $this->response->setJSON($respuesta);
			}

			$encolado = $this->encolarWhatsappNotificacion($result['chatSend'], $logTag);
			if($encolado['error'] || intval($encolado['totalEncolados']) <= 0)
			{
				$db->transRollback();
				$this->core_web_cron_job->revertRunKey($result['jobID'], $result['previousRunKey']);

				$respuesta['error']					= true;
				$respuesta['message']				= $encolado['error'] ? $encolado['message'] : 'NO SE ENCOLO NINGUN MENSAJE';
				$respuesta['summary']['queued']		= 0;
				$this->core_web_cron_job->saveRunSummary($result['jobID'], $respuesta['summary'], $now, 'ERROR AL ENCOLAR');
				return $this->response->setJSON($respuesta);
			}

			$db->transCommit();
			$respuesta['summary']['queued'] = intval($encolado['totalEncolados']);
			$this->core_web_cron_job->saveRunSummary($result['jobID'], $respuesta['summary'], $now);

			log_message('info', $logTag . ' Fin | Cola: ' . $encolado['cola'] . ' | Candidatos: ' . $respuesta['summary']['candidates'] . ' | Encolados: ' . $respuesta['summary']['queued'] . ' | Omitidos: ' . $respuesta['summary']['skipped']);
			return $this->response->setJSON($respuesta);
		}
		catch(\Throwable $ex)
		{
			if($db && $db->transDepth > 0)
				$db->transRollback();

			if($result && !empty($result['jobID']) && !empty($result['lockName']))
				$this->core_web_cron_job->revertRunKey($result['jobID'], $result['previousRunKey']);

			log_message('error', $logTag . ' ' . $ex->getLine() . ' ' . $ex->getMessage());
			$respuesta['error']		= true;
			$respuesta['message']	= $ex->getLine() . ' ' . $ex->getMessage();
			return $this->response->setJSON($respuesta);
		}
		finally
		{
			if($result && !empty($result['lockName']))
				$this->core_web_cron_job->releaseRunLock($result['lockName']);
		}
	}

	function sendWhatsappDiarioMasiveWapi2CobranzaNjGym()
	{
		log_message('info', '[sendWhatsappDiarioMasiveWapi2CobranzaNjGym] Inicio - companyID: ' . APP_COMPANY);

		//Con asistencia por membresias ya no hay cuotas de amortizacion: se usan los recordatorios de membresia
		if($this->core_web_membership->isMembershipSource(APP_COMPANY))
			return $this->sendWhatsappMembershipReminder();

		$objCompany			= $this->Company_Model->get_rowByPK(APP_COMPANY);
		$companyType		= $objCompany ? $objCompany->type : "";
		$companyName		= $objCompany ? $objCompany->name : "";
		$template			= $this->getNotificationTemplate($companyType, "gymCollectionReminderTemplate", implode("\n", [
			"📌 Hola *{nombre}*",
			"",
			"{empresa} te recuerda que tenés un pago de membresía pendiente de *{monto}*.",
			"¡No te pierdás ni un día de entrenamiento y renová tu acceso! 💪",
			"",
			"🆔 *Código de cliente:* {codigo}",
			"📝 *Concepto:* Membresía {empresa}",
			"",
			"⚠️ *No respondas este mensaje*"
		]));

		//Recorrer todos los cobros,
		$objListCollections = $this->Customer_Credit_Document_Model->get_rowByCobroPorGymJalapa(APP_COMPANY);
		if(!$objListCollections)
		{
			log_message('info', '[sendWhatsappDiarioMasiveWapi2CobranzaNjGym] No se encontraron cobros pendientes');
			return $this->response->setJSON(array(
				'error'			=> false,
				'message'		=> 'No se encontraron cobros pendientes',
				'totalCobros'	=> 0,
				'totalMensajes'	=> 0,
				'data'			=> []
			));
		}
		if(count($objListCollections) <= 0)
		{
			log_message('info', '[sendWhatsappDiarioMasiveWapi2CobranzaNjGym] Lista de cobros vacia');
			return $this->response->setJSON(array(
				'error'			=> false,
				'message'		=> 'Lista de cobros vacia',
				'totalCobros'	=> 0,
				'totalMensajes'	=> 0,
				'data'			=> []
			));
		}
		
		log_message('info', '[sendWhatsappDiarioMasiveWapi2CobranzaNjGym] Total cobros encontrados: ' . count($objListCollections));
		
		$chatSend			= [];
		$pathRemember		= "";
		foreach($objListCollections as $item)
		{
			log_message('info', '[sendWhatsappDiarioMasiveWapi2CobranzaNjGym] Procesando cliente: ' . $item->firstName . ' | Phone: ' . $item->phoneNumber . ' | Monto: ' . $item->total . ' ' . $item->simbol);
			
			$rowx 					= array();
			$rowx["firstName"] 		= $item->firstName;
			$rowx["phoneNumber"] 	= getNumberPhone(clearNumero($item->phoneNumber));

			//Cliente sin telefono valido (vacio, "nd", etc.): no se encola
			if(!ctype_digit((string)$rowx["phoneNumber"]) || strlen($rowx["phoneNumber"]) < 8)
			{
				log_message('info', '[sendWhatsappDiarioMasiveWapi2CobranzaNjGym] Omitido sin telefono valido: ' . $item->firstName);
				continue;
			}

			//Plantilla en tb_company_page_setting_large (app_notification / gymCollectionReminderTemplate).
			//En WhatsApp *texto* se muestra en negrita.
			$rowx["mensaje"] 		= $this->core_web_membership->buildReminderMessage($template, [
				"nombre"		=> $item->firstName,
				"codigo"		=> $item->customerNumber,
				"empresa"		=> $companyName,
				"monto"			=> trim($item->simbol . " " . number_format((float)$item->total, 2)),
				"moneda"		=> $item->simbol,
				"facturas"		=> $item->documentos
			]);

			$rowx["urlImage"] 		= "";
			$rowx["provider"] 		= "evolution"; //Mensajes masivos de la cola: siempre por Evolution
			$rowx["origen"] 		= "sendWhatsappDiarioMasiveWapi2CobranzaNjGym";
			$chatSend[]				= $rowx;
		}

		log_message('info', '[sendWhatsappDiarioMasiveWapi2CobranzaNjGym] Total mensajes a enviar: ' . count($chatSend));

		//Los mensajes no se envian aqui: se suben a RabbitMQ y los envia procesarColaWhatsappMasivo (cron cada minuto)
		try
		{
			$queueName		= $this->core_web_rabbitmq->getQueueWhatsappNotification(APP_COMPANY);
			$totalEncolados	= $this->core_web_rabbitmq->publishBatch(APP_COMPANY, $queueName, $chatSend);
		}
		catch(\Throwable $ex)
		{
			log_message('error', '[sendWhatsappDiarioMasiveWapi2CobranzaNjGym] Error encolando en RabbitMQ: ' . $ex->getMessage());
			return $this->response->setJSON(array(
				'error'			=> true,
				'message'		=> 'Error encolando en RabbitMQ: ' . $ex->getMessage(),
				'totalCobros'	=> count($objListCollections),
				'totalMensajes'	=> count($chatSend),
				'totalEncolados'=> 0,
				'data'			=> $chatSend
			));
		}

		log_message('info', '[sendWhatsappDiarioMasiveWapi2CobranzaNjGym] Fin del proceso | Cola: ' . $queueName . ' | Encolados: ' . $totalEncolados);

		return $this->response->setJSON(array(
			'error'			=> false,
			'message'		=> SUCCESS,
			'totalCobros'	=> count($objListCollections),
			'totalMensajes'	=> count($chatSend),
			'totalEncolados'=> $totalEncolados,
			'cola'			=> $queueName,
			'data'			=> $chatSend
		));


	}

	/**
	 * Consumidor de las colas de WhatsApp en RabbitMQ (RABBITMQ_QUEUE_WHATSAPP solo las habilita).
	 * Pensado para un cron cada minuto: procesa un lote acotado y termina antes del siguiente disparo.
	 * Primero consume la cola de NOTIFICACIONES (<type>_Notificacion_: facturas, taller, cobranza, jobs)
	 * y con el cupo de mensajes/tiempo que sobre la de CAMPAÑAS (<type>_Campana_: app_cxc_advertising).
	 * Cada mensaje trae phoneNumber, mensaje, provider y media (opcional; los payloads viejos traen urlImage = imagen).
	 *  - Sin templateName: core_web_whatsap::sendWhatsapp (provider sugerido; lo resuelve resolveWhatsappProvider).
	 *  - Con templateName siempre se usa la plantilla de Meta (languageCode, bodyParams, headerImage).
	 * La instancia de Evolution es siempre tb_company.type + "_" + WHATSAP_URL_REQUEST_SESSION (sin cache).
	 * Segmentos opcionales de la URL:
	 *  - maxMensajes : mensajes por ejecucion (por defecto 15)
	 *  - maxSegundos : duracion maxima de la ejecucion (por defecto 50)
	 *  - pausa       : segundos entre envios para evitar bloqueos de WhatsApp (por defecto 3)
	 * Ej: app_notification/procesarColaWhatsappMasivo/maxMensajes/15/maxSegundos/50/pausa/3
	 * @return \CodeIgniter\HTTP\Response JSON con el resumen del consumo
	 */
	//http://localhost/posmev4/app_notification/procesarColaWhatsappMasivo
	//https://posme.net/v4posme/posme/public/app_notification/procesarColaWhatsappMasivo/maxMensajes/1/maxSegundos/5/pausa/1/
	function procesarColaWhatsappMasivo()
	{
		$logTag 		= '[procesarColaWhatsappMasivo]';
		try
		{
			$maxMensajes	= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "maxMensajes"); //--finuri
			$maxSegundos	= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "maxSegundos"); //--finuri
			$pausa			= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "pausa"); //--finuri
			$maxMensajes	= intval($maxMensajes) > 0 ? intval($maxMensajes) : 15;
			$maxSegundos	= intval($maxSegundos) > 0 ? intval($maxSegundos) : 50;
			$pausa			= is_numeric($pausa) && intval($pausa) >= 0 ? intval($pausa) : 3;

			//El cron no debe cortarse a mitad de un envio por max_execution_time
			set_time_limit($maxSegundos + 60);

			$queueName			= $this->core_web_rabbitmq->getQueueWhatsappNotification(APP_COMPANY);
			$queueNameCampana	= $this->core_web_rabbitmq->getQueueWhatsapp(APP_COMPANY);
			$whatsap			= $this->core_web_whatsap;

			log_message('info', $logTag . ' Inicio - companyID: ' . APP_COMPANY . ' | colas: ' . $queueName . ', ' . $queueNameCampana);

			$procesarMensaje	= function($payload) use ($whatsap, $logTag)
			{
				$phoneNumber	= trim((string)($payload["phoneNumber"] ?? ""));
				$mensaje		= (string)($payload["mensaje"] ?? "");
				$provider		= strtolower(trim((string)($payload["provider"] ?? "")));
				$templateName	= trim((string)($payload["templateName"] ?? ""));
				$esPlantilla	= $templateName != "";

				//Archivo: payload nuevo trae media; los viejos traen urlImage (siempre imagen)
				$media			= is_array($payload["media"] ?? null) ? $payload["media"] : [];
				$urlImage		= trim((string)($payload["urlImage"] ?? ""));
				if(trim((string)($media["url"] ?? "")) == "" && $urlImage != "")
					$media		= ["type" => "image", "url" => $urlImage, "fileName" => "", "fileExt" => ""];
				$tieneArchivo	= trim((string)($media["url"] ?? "")) != "";

				//Telefono invalido (vacio, "nd", etc.) o sin texto ni archivo: no se reintenta, va a la cola de error.
				//Sin telefono la libreria de WhatsApp enviaria al numero del comercio.
				//La plantilla de Meta no exige mensaje (el texto lo arma Meta con bodyParams).
				if(!ctype_digit($phoneNumber) || strlen($phoneNumber) < 8 || (!$esPlantilla && trim($mensaje) == "" && !$tieneArchivo))
				{
					log_message('info', $logTag . ' Descartado - telefono: ' . $phoneNumber);
					return \App\Libraries\core_web_rabbitmq::RESULT_DESCARTAR;
				}

				//Solo las plantillas aprobadas van por Meta: con templateName siempre se usa la plantilla
				if($esPlantilla)
				{
					$bodyParams	= is_array($payload["bodyParams"] ?? null) ? $payload["bodyParams"] : [];
					$response 	= $whatsap->sendMessageByMetaCloudTemplate(APP_COMPANY, $templateName, (string)($payload["languageCode"] ?? ""), $bodyParams, $phoneNumber, trim((string)($payload["headerImage"] ?? "")));
					$enviado	= is_array($response) && !empty($response["success"]);
				}
				else
				{
					$result		= $whatsap->sendWhatsapp(APP_COMPANY, $phoneNumber, $mensaje, $provider, $media);
					$enviado	= $result["success"];
					if(!$enviado)
						log_message('error', $logTag . ' Telefono: ' . $phoneNumber . ' | provider: ' . $result["provider"] . ' | error: ' . $result["error"]);
				}

				log_message('info', $logTag . ' Telefono: ' . $phoneNumber . ' | enviado: ' . ($enviado ? 'SI' : 'NO'));
				return $enviado;
			};

			//1. Notificaciones primero
			$inicio			= time();
			$resumen		= $this->core_web_rabbitmq->consume(APP_COMPANY, $queueName, $procesarMensaje, $maxMensajes, $maxSegundos, $pausa);

			//2. Campañas con el cupo de mensajes y tiempo que sobre
			$restanMensajes	= $maxMensajes - intval($resumen["procesados"]);
			$restanSegundos	= $maxSegundos - (time() - $inicio);
			$resumenCampana	= null;
			if($restanMensajes > 0 && $restanSegundos > 0)
				$resumenCampana = $this->core_web_rabbitmq->consume(APP_COMPANY, $queueNameCampana, $procesarMensaje, $restanMensajes, $restanSegundos, $pausa);

			return $this->response->setJSON(array(
				'error'				=> false,
				'message'			=> SUCCESS,
				'cola'				=> $queueName,
				'resumen'			=> $resumen,
				'colaCampana'		=> $queueNameCampana,
				'resumenCampana'	=> $resumenCampana
			));
		}
		catch(\Throwable $ex)
		{
			log_message('error', $logTag . ' ' . $ex->getLine() . ' ' . $ex->getMessage());
			return $this->response->setJSON(array(
				'error'			=> true,
				'message'		=> $ex->getLine() . ' ' . $ex->getMessage()
			));
		}
	}

	/**
	 * Consumidor (cron) de la cola de correo <tb_company.type>_Email_ (RABBITMQ_QUEUE_EMAIL habilitado).
	 * Cada mensaje trae {companyID, to, subject, body, options, origen} y se envia con core_web_email::sendNow.
	 * Si el SMTP no responde (error de conexion) el mensaje se pospone sin gastar intentos y se corta la ejecucion.
	 * Segmentos opcionales de la URL:
	 *  - maxMensajes : correos por ejecucion (por defecto 30)
	 *  - maxSegundos : duracion maxima de la ejecucion (por defecto 50)
	 *  - pausa       : segundos entre envios (por defecto 0)
	 * Ej: app_notification/procesarColaEmail/maxMensajes/30/maxSegundos/50/pausa/0
	 * @return \CodeIgniter\HTTP\Response JSON con el resumen del consumo
	 */
	//http://localhost/posmev4/app_notification/procesarColaEmail
	function procesarColaEmail()
	{
		$logTag 		= '[procesarColaEmail]';
		try
		{
			$maxMensajes	= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "maxMensajes"); //--finuri
			$maxSegundos	= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "maxSegundos"); //--finuri
			$pausa			= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "pausa"); //--finuri
			$maxMensajes	= intval($maxMensajes) > 0 ? intval($maxMensajes) : 30;
			$maxSegundos	= intval($maxSegundos) > 0 ? intval($maxSegundos) : 50;
			$pausa			= is_numeric($pausa) && intval($pausa) >= 0 ? intval($pausa) : 0;

			//El cron no debe cortarse a mitad de un envio por max_execution_time
			set_time_limit($maxSegundos + 60);

			$queueName		= $this->core_web_rabbitmq->getQueueEmail(APP_COMPANY);
			$coreWebEmail	= $this->core_web_email;

			log_message('info', $logTag . ' Inicio - companyID: ' . APP_COMPANY . ' | cola: ' . $queueName);

			$resumen		= $this->core_web_rabbitmq->consume(APP_COMPANY, $queueName, function($payload) use ($coreWebEmail)
			{
				return $coreWebEmail->processQueuePayload(is_array($payload) ? $payload : array());
			}, $maxMensajes, $maxSegundos, $pausa);

			return $this->response->setJSON(array(
				'error'		=> false,
				'message'	=> SUCCESS,
				'cola'		=> $queueName,
				'resumen'	=> $resumen
			));
		}
		catch(\Throwable $ex)
		{
			log_message('error', $logTag . ' ' . $ex->getLine() . ' ' . $ex->getMessage());
			return $this->response->setJSON(array(
				'error'		=> true,
				'message'	=> $ex->getLine() . ' ' . $ex->getMessage()
			));
		}
	}

	/**
	 * Copia de sendWhatsappDiarioMasiveWapi2CobranzaNjGym que encola el recordatorio en RabbitMQ
	 * con una plantilla aprobada de WhatsApp por Meta Cloud API (sirve fuera de la ventana de 24 h).
	 * El envio lo hace procesarColaWhatsappMasivo.
	 * Segmentos opcionales de la URL:
	 *  - templateName : nombre de la plantilla en Meta (por defecto recordatorio_pago_njgym)
	 *  - languageCode : idioma de la plantilla (por defecto es)
	 * Variables que se envian al cuerpo de la plantilla: {{1}} = nombre del cliente, {{2}} = codigo de cliente.
	 * Ej: app_notification/sendWhatsappDiarioMasiveMetaTemplateCobranzaNjGym/templateName/mi_plantilla/languageCode/es
	 * @return \CodeIgniter\HTTP\Response JSON con el resultado por cliente
	 */
	//http://localhost/posmev4/app_notification/sendWhatsappDiarioMasiveMetaTemplateCobranzaNjGym/templateName/recordatorio_pago_njgym/languageCode/es
	function sendWhatsappDiarioMasiveMetaTemplateCobranzaNjGym()
	{
		$logTag 		= '[sendWhatsappDiarioMasiveMetaTemplateCobranzaNjGym]';
		log_message('info', $logTag . ' Inicio - companyID: ' . APP_COMPANY);

		//Con asistencia por membresias se usan los recordatorios de membresia (respeta templateName/languageCode de la URL)
		if($this->core_web_membership->isMembershipSource(APP_COMPANY))
			return $this->sendWhatsappMembershipReminder();

		$templateName	= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "templateName"); //--finuri
		$languageCode	= /*--ini uri*/ helper_SegmentsValue($this->uri->getSegments(), "languageCode"); //--finuri
		$templateName	= trim((string)$templateName) != "" ? trim((string)$templateName) : "recordatorio_pago_njgym";
		$languageCode	= trim((string)$languageCode) != "" ? trim((string)$languageCode) : "es";

		log_message('info', $logTag . ' Plantilla: ' . $templateName . ' | Idioma: ' . $languageCode);

		//Recorrer todos los cobros,
		$objListCollections = $this->Customer_Credit_Document_Model->get_rowByCobroPorGymJalapa(APP_COMPANY);
		if(!$objListCollections || count($objListCollections) <= 0)
		{
			log_message('info', $logTag . ' No se encontraron cobros pendientes');
			return $this->response->setJSON(array(
				'error'			=> false,
				'message'		=> 'No se encontraron cobros pendientes',
				'cola'			=> '',
				'totalMensajes'	=> 0,
				'totalEncolados'=> 0,
				'totalCobros'	=> 0,
				'totalErrores'	=> 0,
				'data'			=> []
			));
		}

		log_message('info', $logTag . ' Total cobros encontrados: ' . count($objListCollections));

		$resultado		= [];
		$chatSend		= [];
		$totalErrores	= 0;
		foreach($objListCollections as $item)
		{
			$phoneNumber	= getNumberPhone(clearNumero($item->phoneNumber));
			log_message('info', $logTag . ' Procesando cliente: ' . $item->firstName . ' | Phone: ' . $phoneNumber);

			$rowx 					= array();
			$rowx["firstName"] 		= $item->firstName;
			$rowx["customerNumber"] = $item->customerNumber;
			$rowx["phoneNumber"] 	= $phoneNumber;

			//Sin telefono no se envia: la libreria usaria el numero del comercio como destino
			if(trim((string)$phoneNumber) == "")
			{
				$rowx["enviado"]	= false;
				$rowx["mensaje"]	= "Cliente sin numero de telefono";
				$resultado[]		= $rowx;
				$totalErrores++;
				continue;
			}

			//{{1}} = nombre, {{2}} = codigo de cliente (mismo orden que la plantilla)
			$rowx["mensaje"]		= "";
			$rowx["urlImage"]		= "";
			$rowx["provider"]		= "evolution"; //Masivo de la cola; procesarColaWhatsappMasivo lo envia por Meta al traer templateName
			$rowx["templateName"]	= $templateName;
			$rowx["languageCode"]	= $languageCode;
			$rowx["bodyParams"]		= [
				$item->firstName,
				$item->customerNumber
			];
			$rowx["origen"]			= "sendWhatsappDiarioMasiveMetaTemplateCobranzaNjGym";
			$chatSend[]				= $rowx;
			$resultado[]			= $rowx;
		}

		//Los mensajes no se envian aqui: se suben a RabbitMQ y los envia procesarColaWhatsappMasivo (cron cada minuto)
		$encolado					= $this->encolarWhatsappNotificacion($chatSend, $logTag);
		$encolado['totalCobros']	= count($objListCollections);
		$encolado['totalErrores']	= $totalErrores;
		$encolado['data']			= $resultado;

		log_message('info', $logTag . ' Fin del proceso | Encolados: ' . $encolado['totalEncolados'] . ' | Sin telefono: ' . $totalErrores);

		return $this->response->setJSON($encolado);
	}

	function sendWhatsappDiarioMasivePosMeConnect()
	{
		//Obtener la lista de recordatorios
		$tagName			= "ENVIAR WHATSAPP A CLIENTE";
		$objTag				= $this->Tag_Model->get_rowByName($tagName);
		
		$objListRemember 	= $this->Remember_Model->getNotificationCompanyByTagId(APP_COMPANY,$objTag->tagID);
		$objParameter		= $this->core_web_parameter->getParameter("CORE_CSV_SPLIT", APP_COMPANY);
		$characterSplie 	= $objParameter->value;
		$chatSend			= [];
		$session 			= session();
		$mensaje			= "";
		$pathRemember		= "";
		
		if(!$objListRemember)
		return;
			
		foreach($objListRemember as $objRemember)
		{
			if($objRemember->leerFile == 0)
				continue;
			
			//Obtener la lista de mensajes
			$path 			= PATH_FILE_OF_APP . "/company_" . APP_COMPANY . "/component_76/component_item_" . $objRemember->rememberID;
			$pathRemember 	= $path;
			$path 			= $path . '/send.csv';
			if (!file_exists($path))
				continue;
			
			
			$this->csvreader->separator = $characterSplie;
			$table 						= $this->csvreader->parse_file($path);

			
			if (!$table)
				continue;
			
			if (count($table) <= 0) 
				continue;
				
			
			if (!array_key_exists("Destino", $table[0])) {
				$table = null;
			}
			if (!array_key_exists("Mensaje", $table[0])) {
				$table = null;
			}

			if (is_null($table))
				continue;
			
			$objListCustomer = array();
			foreach ($table as $row) 
			{
				$rowx 					= array();
				$rowx["firstName"] 		= "";
				$rowx["phoneNumber"] 	= $row["Destino"];
				$rowx["mensaje"] 		= $row["Mensaje"];
				$rowx["urlImage"]		= array_key_exists("Imagen", $row) ? $row["Imagen"] : "";
				$rowx["rememberID"]		= $objRemember->rememberID;
				$rowx["key"]			= $rowx["phoneNumber"].$row["Mensaje"].$rowx["urlImage"];
				array_push($objListCustomer, $rowx);
			}	
			
			//Obtener los clientes unicos eliminar los repetidos
			$objListCustomerNuevoArray 		= [];
			$objListCustomerUnicos 			= [];
			foreach ($objListCustomer as $obj) {
				if (!in_array($obj["key"], $objListCustomerUnicos)) {
					$objListCustomerUnicos[] 	 = $obj["key"];
					$objListCustomerNuevoArray[] = $obj;
					$chatSend[]					 = $obj;
				}
			}
		}
	
		//Cada fila se encola por Evolution; la imagen (columna Imagen) es relativa a la carpeta del recordatorio
		//y se convierte en URL publica para que el proveedor la descargue
		foreach ($chatSend as $chat)
		{
			$media 		= [];
			$urlImage 	= trim((string) $chat["urlImage"]);
			if ($urlImage != "")
			{
				$filePath 	= PATH_FILE_OF_APP . "/company_" . APP_COMPANY . "/component_76/component_item_" . $chat["rememberID"] . "/" . $urlImage;
				if (file_exists($filePath))
				{
					$media = [
						"type"     => "image",
						"url"      => base_url() . "/resource/file_company/company_" . APP_COMPANY . "/component_76/component_item_" . $chat["rememberID"] . "/" . rawurlencode($urlImage),
						"fileName" => pathinfo($urlImage, PATHINFO_FILENAME),
						"fileExt"  => strtolower(pathinfo($urlImage, PATHINFO_EXTENSION))
					];
				}
			}
			$this->core_web_whatsap->queueWhatsappMessage(APP_COMPANY, $chat["phoneNumber"], $chat["mensaje"], "evolution", $media, "sendWhatsappDiarioMasivePosMeConnect");
		}
		return;


	}
	function sendWhatsapp_ChicExtensiones_Citas()
	{
		log_message("info", print_r("sendWhatsapp_ChicExtensiones_Citas", true));
		$emailProperty 	= $this->core_web_parameter->getParameter("CORE_PROPIETARY_EMAIL", APP_COMPANY);
		$emailProperty 	= $emailProperty->value;
		$phoneProperty  = $this->core_web_parameter->getParameter("CORE_PROPIETARY_PHONE", APP_COMPANY);
		$phoneProperty 	= $phoneProperty->value;		
		$objCompany  	= $this->Company_Model->get_rowByPK(APP_COMPANY);
		$objNotificar 	= $this->Transaction_Master_Detail_Model->ChicExtensiones_get_Citas(APP_COMPANY);
		$chatSend		= [];

		if ($objNotificar)
		{	
			//Obener los numeros de los colaboradores
			$employersPhones = [];
			foreach ($objNotificar as $item) {
				if (!empty($item->phoneEmployer)) {
					$employersPhones[] = clearNumero($item->phoneEmployer);
				}
			}
			// Eliminar duplicados
			$employersPhones = array_unique($employersPhones);
			foreach ($employersPhones as $phoneEmployer) 
			{
				$companyNameSummary	= clearNumero($phoneEmployer) == clearNumero("+(505) 8693-4022") ? "Hi Beauty" : "CHIC";
				
				// Cabecera de la tabla
				$tabla 				= "📅 Citas programadas para hoy

	Hola 👋
	A continuación, te compartimos el listado de personas que tienen cita el día de hoy en ".$companyNameSummary." 💇‍♀️✨";

				foreach ($objNotificar as $i) {
					
					// Filtrar solo las citas del empleador actual
					if (clearNumero($i->phoneEmployer) != $phoneEmployer) {
						continue;
					}
					
					$dt 		 	= \DateTime::createFromFormat('Y-m-d H:i:s', $i->SiguienteVisita);
					$fecha       	= $dt->format("Y-m-d");
					$hora        	= $dt->format("h:i A");
					$cliente     	= $i->firstName;
					$phone		 	= $i->phoneCustomer;
					$companyName	= clearNumero($i->phoneEmployer) == clearNumero("+(505) 8693-4022") ? "Hi Beauty" : "CHIC";
					$descripcion 	= $i->note ?? "Cita programada"; // si tienes ese campo en DB úsalo

					$tabla .= "
	👤 ".$cliente."
	📞 ".$phone."
	";

					
					$row = "
	📅 Hola buenos dias ✨️✨️
	".$cliente." 👋

	Le escribo para  recordarle la cita que tenemos programada para el dia de hoy a la hora acordada 🤗💗
	
	
	¡Te esperamos! 💖⏰
	".$companyName."
					";
	
					echo "</br>";
					echo "</br>";
					echo "Cliente:--".$row;
					
					// También lo dejas en log si lo necesitas
					log_message("info", "Cita de: $cliente programada para: $fecha $hora");
					//Mensaje al cliente: se encola en RabbitMQ (masivo: siempre por Evolution)
					$chatSend[] = [
						"firstName"		=> $cliente,
						"phoneNumber"	=> getNumberPhone(clearNumero($phone)),
						"mensaje"		=> $row,
						"urlImage"		=> "",
						"provider"		=> "evolution",
						"origen"		=> "sendWhatsapp_ChicExtensiones_Citas"
					];
				}
				
				
				 // Cerrar la tabla
				$tabla .= "";			
				log_message("info", print_r($tabla,true));

				// Parámetros para la vista del correo
				$params_["objCompany"]    = $objCompany;
				$params_["mensaje"]       = $tabla;

				echo "</br>";
				echo "</br>";
				echo "Sucursal:--".$tabla;
				//Mensaje al colaborador con el listado: se encola en RabbitMQ (masivo: siempre por Evolution)
				$chatSend[] = [
					"firstName"		=> "",
					"phoneNumber"	=> getNumberPhone(clearNumero($phoneEmployer)),
					"mensaje"		=> $tabla,
					"urlImage"		=> "",
					"provider"		=> "evolution",
					"origen"		=> "sendWhatsapp_ChicExtensiones_Citas"
				];
			}
		}

		//Los mensajes no se envian aqui: se suben a RabbitMQ y los envia procesarColaWhatsappMasivo (cron cada minuto)
		$encolado = $this->encolarWhatsappNotificacion($chatSend, "[sendWhatsapp_ChicExtensiones_Citas]");
		echo "</br>Cola: " . $encolado["cola"] . " | Encolados: " . $encolado["totalEncolados"] . " " . $encolado["message"];

		echo "
		SUCCESS";
	}

	// Obtener y almacenar resultados de Loto Nicaragua desde nuevaya.com.ni
	// Ejecutado por cron job cada hora
	// Requisitos: 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14
	function getResultLotoNicaragua()
	{
		try {
			
		

			// 3. INICIALIZAR contadores y librerías
			$totalProcessed = 0;
			$totalSuccess   = 0;
			$totalErrors    = 0;
			$errorDetails   = [];
			$hourResult 	= helper_SegmentsValue($this->uri->getSegments(), "hourResult");
			//12:00 m
			//3:00 pm
			//6:00 pm
			//9:00 pm
			//Terminación 2 – Martes 10 MARZO

			$httpClient = new \App\Libraries\core_web_loto_nicaragua_http_client();
			log_message('info', '[getResultLotoNicaragua] Inicio - companyID: ' . APP_COMPANY);

			// 4. OBTENER items activos de la empresa
			$items = $this->Item_Model->get_rowByCompany(APP_COMPANY);

			if (!$items || count($items) === 0) 
			{
				return $this->response->setJSON([
					'success'      => false,
					'message'      => 'No hay items configurados para esta empresa',
					'processed'    => 0,
					'successful'   => 0,
					'errors'       => 0,
					'errorDetails' => [],
					'timestamp'    => date('Y-m-d H:i:s'),
				]);
			}

			// 5. LIMITAR a 100 items por ejecución (Requisito 13.5)
			$items = array_slice((array) $items, 0, 100);

			log_message('info', '[getResultLotoNicaragua] Obtener el resultado de la loto diaria basado en el segundo metodo:');
			$resultado = $httpClient->obtenerResultados();
			log_message("error",print_r($resultado,true));

			// 6. PROCESAR cada item
			foreach ($items as $item) 
			{

				// Solo items activos
				if ((int) $item->isActive !== 1)
					continue;

				$totalProcessed++;

				

				// Validar reference2 (tipo de lotería)
				if (empty($item->reference2)) {
					$errorDetails[] = ['itemID' => $item->itemID, 'error' => 'Tipo de lotería no configurado (reference2 vacío)'];
					$totalErrors++;
					continue;
				}

				// Validar dominio permitido (nuevaya.com.ni)
				try 
				{
					//wg-// Obtener HTML
					//wg-$html = $httpClient->fetchLotteryResults($item->reference1);
					//wg-if ($html === null) {
					//wg-	log_message('info', '[getResultLotoNicaragua] Error al obtener HTML desde la URL: ' . $html);
					//wg-	$errorDetails[] = ['itemID' => $item->itemID, 'error' => 'Error al obtener HTML desde la URL'];
					//wg-	$totalErrors++;
					//wg-	continue;
					//wg-}

					//wg-// Parsear resultados
					//wg-$results = $httpClient->parseResults($html,$hourResult);
					//wg-if ($results === null) {
					//wg-	log_message('info', '[getResultLotoNicaragua] No se encontraron resultados en el HTML: ' . $html);
					//wg-	$errorDetails[] = ['itemID' => $item->itemID, 'error' => 'No se encontraron resultados en el HTML'];
					//wg-	$totalErrors++;
					//wg-	continue;
					//wg-}


					// Preparar datos para inserción (Requisito 6)
					$lotteryType 			= htmlspecialchars(strip_tags($item->reference2), ENT_QUOTES, 'UTF-8');
					$winNumber				= "";

					if($lotteryType == "lotoPremia2")
					{
						$winNumber				= $resultado["premiaLoto_001"]."-".$resultado["premiaLoto_002"];
					}
					if($lotteryType == "lotoTermionacion2")
					{
						$winNumber				= $resultado["terminacion2"];
					}
					if($lotteryType == "lotoJuega3")
					{
						$winNumber				= $resultado["juega3"];
					}
					if($lotteryType == "lotoFechas")
					{
						$winNumber				= $resultado["fechaLoto_001"]." ".$resultado["fechaLoto_002"];
					}
					if($lotteryType == "lotoDiaria")
					{
						$winNumber				= $resultado["lotoDiaria_001"]."-".$resultado["lotoDiaria_002"]."-".$resultado["lotoDiaria_003"];
					}


					$data                   = null;
					$data["from"]           = $lotteryType;
					$data["programDate"]    = date_format(date_create(), "Y-m-d");
					$data["programHour"]    = $hourResult;
					$data["phoneFrom"]      = $winNumber;
					$data["summary"]        = "LOTO_NICARAGUA";
					$data["title"]          = "Resultado " . $lotteryType;
					$data["message"]        = "---";
					$data["createdOn"]      = date_format(date_create(), "Y-m-d H:i:s");
					$data["isActive"]       = 1;
					$data["sendOn"]         = null;
					$data["to"] 			= $item->itemID;
					$data["sendEmailOn"]    = null;
					$data["sendWhatsappOn"] = null;

					// Insertar en base de datos
					$notificationID = $this->Notification_Model->insert_app_posme($data);

					if ($notificationID > 0) 
					{
						$totalSuccess++;
						log_message('info', '[getResultLotoNicaragua] Insertado notificationID: ' . $notificationID . ' - itemID: ' . $item->itemID);
					} else {
						$errorDetails[] = ['itemID' => $item->itemID, 'error' => 'Error al insertar en base de datos'];
						$totalErrors++;
						log_message('error', '[getResultLotoNicaragua] Fallo inserción - itemID: ' . $item->itemID);
					}

				} 
				catch (\Exception $ex) 
				{
					$errorDetails[] = ['itemID' => $item->itemID, 'error' => $ex->getMessage()];
					$totalErrors++;
					log_message('error', '[getResultLotoNicaragua] Excepción en itemID ' . $item->itemID . ': ' . $ex->getMessage());
				}

				// Liberar memoria
				unset($html, $results, $data);
			}

			log_message('info', '[getResultLotoNicaragua] Fin - processed: ' . $totalProcessed . ', successful: ' . $totalSuccess . ', errors: ' . $totalErrors);
			return $this->response
				->setHeader('X-Content-Type-Options', 'nosniff')
				->setHeader('X-Frame-Options', 'DENY')
				->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate')
				->setJSON([
					'success'      => true,
					'processed'    => $totalProcessed,
					'successful'   => $totalSuccess,
					'errors'       => $totalErrors,
					'errorDetails' => $errorDetails,
					'timestamp'    => date('Y-m-d H:i:s'),
				]);

		} 
		catch (\Exception $ex) 
		{
			log_message('error', '[getResultLotoNicaragua] Error global: ' . $ex->getMessage());
			return $this->response->setJSON([
				'error'   => true,
				'message' => $ex->getLine() . " " . $ex->getMessage(),
			]);
		}
	}

	/*ejecutar 1 ves al dia a las 0 horas en utc*/
	//Notifica por correo las ordenes de taller proximas (3,2,1 y 0 dias antes del nextVisit)
	//curl "https://posme.net/v4posme/chic/public/app_notification/sendEmailOrdenTallerProximaVisita"
	//0 0 * * *
	function sendEmailOrdenTallerProximaVisita()
	{
		try {
			ini_set('max_execution_time', 0);

			$companyID      = APP_COMPANY;
			$objCompany     = $this->Company_Model->get_rowByPK($companyID);

			//Correo del propietario
			$emailProperty  = $this->core_web_parameter->getParameter("CORE_PROPIETARY_EMAIL", $companyID);
			$emailProperty  = $emailProperty->value;

			//Logo de la empresa
			$objLogo        = $this->core_web_parameter->getParameter("CORE_COMPANY_LOGO", $companyID);

			//Obtener las ordenes de taller a notificar (0,1,2,3,4,5 dias)
			$objNotificar   = $this->Transaction_Master_Model->getProgrammingOrdenTallerToNotify($companyID);

			if (!$objNotificar || count($objNotificar) <= 0) {
				echo "SUCCESS (sin ordenes por notificar)";
				return;
			}

			//Agrupar por dias de anticipacion
			$grupos = [5 => [] , 4 => [],3 => [], 2 => [], 1 => [], 0 => []];
			foreach ($objNotificar as $i) {
				$dias = (int) $i->diasRestantes;
				if (array_key_exists($dias, $grupos)) {
					$grupos[$dias][] = $i;
				}
			}

			$titulosGrupo = [
				5 => "Ordenes de taller en 5 dias",
				4 => "Ordenes de taller en 4 dias",
				3 => "Ordenes de taller en 3 dias",
				2 => "Ordenes de taller en 2 dias",
				1 => "Ordenes de taller manana (1 dia)",
				0 => "Ordenes de taller para hoy"
			];

			//Construir el cuerpo con tablas estilizadas
			$mensaje = "";
			foreach ([ 5, 4, 3, 2, 1, 0] as $dias) {
				if (count($grupos[$dias]) <= 0) {
					continue;
				}

				$mensaje .= "<h3 style='font-family:Arial,sans-serif; color:#333; margin:18px 0 8px 0;'>" . $titulosGrupo[$dias] . "</h3>";
				$mensaje .= "<table style='border-collapse:collapse; width:100%; font-family:Arial,sans-serif; font-size:12px; margin-bottom:20px;'>";
				$mensaje .= "<thead>";
				$mensaje .= "<tr style='background:#4e73df; color:#ffffff;'>";
				$mensaje .= "<th style='border:1px solid #ddd; padding:8px; text-align:left;'>Orden</th>";
				$mensaje .= "<th style='border:1px solid #ddd; padding:8px; text-align:left;'>Visita</th>";
				$mensaje .= "<th style='border:1px solid #ddd; padding:8px; text-align:left;'>Estado</th>";
				$mensaje .= "<th style='border:1px solid #ddd; padding:8px; text-align:left;'>Cliente</th>";
				$mensaje .= "<th style='border:1px solid #ddd; padding:8px; text-align:left;'>Telefono</th>";
				$mensaje .= "<th style='border:1px solid #ddd; padding:8px; text-align:left;'>Activo Fijo</th>";
				$mensaje .= "<th style='border:1px solid #ddd; padding:8px; text-align:left;'>Departamento</th>";
				$mensaje .= "<th style='border:1px solid #ddd; padding:8px; text-align:left;'>Municipio</th>";
				$mensaje .= "<th style='border:1px solid #ddd; padding:8px; text-align:left;'>Direccion Activo</th>";
				$mensaje .= "<th style='border:1px solid #ddd; padding:8px; text-align:left;'>Direccion Cliente</th>";
				$mensaje .= "<th style='border:1px solid #ddd; padding:8px; text-align:left;'>Nota</th>";
				$mensaje .= "</tr>";
				$mensaje .= "</thead>";
				$mensaje .= "<tbody>";

				$fila = 0;
				foreach ($grupos[$dias] as $i) {
					$bg         = ($fila % 2 == 0) ? "#ffffff" : "#f8f9fc";
					$fila++;

					$activoFijo = trim($i->activoNombre . " " . $i->activoMarca . " " . $i->activoModelo);
					$activoFijo = $i->activoCodigo != "" ? ($i->activoCodigo . " - " . $activoFijo) : $activoFijo;

					$mensaje .= "<tr style='background:" . $bg . ";'>";
					$mensaje .= "<td style='border:1px solid #ddd; padding:8px;'>" . htmlspecialchars($i->transactionNumber) . "</td>";
					$mensaje .= "<td style='border:1px solid #ddd; padding:8px;'>" . htmlspecialchars($i->transactionOn) . "</td>";
					$mensaje .= "<td style='border:1px solid #ddd; padding:8px;'>" . htmlspecialchars($i->estado) . "</td>";
					$mensaje .= "<td style='border:1px solid #ddd; padding:8px;'>" . htmlspecialchars(trim($i->clienteCodigo . " " . $i->clienteNombre)) . "</td>";
					$mensaje .= "<td style='border:1px solid #ddd; padding:8px;'>" . htmlspecialchars($i->clienteTelefono) . "</td>";
					$mensaje .= "<td style='border:1px solid #ddd; padding:8px;'>" . htmlspecialchars($activoFijo) . "</td>";
					$mensaje .= "<td style='border:1px solid #ddd; padding:8px;'>" . htmlspecialchars($i->departamento) . "</td>";
					$mensaje .= "<td style='border:1px solid #ddd; padding:8px;'>" . htmlspecialchars($i->municipio) . "</td>";
					$mensaje .= "<td style='border:1px solid #ddd; padding:8px;'>" . htmlspecialchars($i->activoDireccion) . "</td>";
					$mensaje .= "<td style='border:1px solid #ddd; padding:8px;'>" . htmlspecialchars($i->clienteDireccion) . "</td>";
					$mensaje .= "<td style='border:1px solid #ddd; padding:8px;'>" . htmlspecialchars($i->note ?? "") . "</td>";
					$mensaje .= "</tr>";
				}

				$mensaje .= "</tbody>";
				$mensaje .= "</table>";
			}

			//Parametros para la vista del correo (incluye logo)
			$params_["objCompany"]  = $objCompany;
			$params_["objLogo"]     = $objLogo;
			$params_["mensaje"]     = $mensaje;

			$subject = "Ordenes de taller - Proximas visitas (" . date("Y-m-d") . ")";

			//Correo con logo embebido (CID): la vista usa el marcador y core_web_email lo cambia por el CID real al enviar
			$logoPath			= PATH_FILE_OF_APP_ROOT . '/img/logos/' . $objLogo->value;
			$params_["logoCID"]	= file_exists($logoPath) ? \App\Libraries\core_web_email::CID_LOGO : '';
			$options			= $params_["logoCID"] != '' ? array("inline" => array(array("path" => $logoPath, "placeholder" => \App\Libraries\core_web_email::CID_LOGO))) : array();

			$body 		= /*--inicio view*/ view('app_notification/orden_taller/email_proxima_visita', $params_); //--finview
			$resultSend = $this->core_web_email->queueEmail($companyID, $emailProperty, $subject, $body, $options, "app_notification::sendEmailOrdenTallerProximaVisita");
			
			echo "</br>";
			echo "</br>";
			echo $body;
			echo "</br>";
			echo "</br>";
			echo "<h1 style='text-align: center;'>resulado de envio:".print_r($resultSend,true)." : ".$emailProperty."</h1>";
			echo "</br>";
			echo "</br>";

		} catch (\Exception $ex) {
			log_message('error', '[sendEmailOrdenTallerProximaVisita] Error: ' . $ex->getLine() . " " . $ex->getMessage());
			echo "ERROR: " . $ex->getMessage();
		}
	}

	/*ejecutar 1 ves al dia a las 0 horas (medianoche)*/
	//Genera automaticamente la siguiente orden de taller (requerida) para las ordenes
	//que no tienen referencia de origen (sourceWarehouseID null o <= 0) y cuya nextVisit
	//se cumple dentro de 5 dias. Usa la logica central createOrdenTallerFromExisting.
	//curl "https://posme.net/v4posme/chic/public/app_notification/crearRequetTaller"
	//0 0 * * *
	function crearRequetTaller()
	{
		try {
			ini_set('max_execution_time', 0);

			$companyID		= APP_COMPANY;

			//Construir una sesion minima para la logica de creacion (job sin usuario autenticado)
			$dataSession			= array();
			$objUser				= new \stdClass();
			$objUser->userID		= APP_USERADMIN;
			$objUser->companyID		= $companyID;
			$objUser->branchID		= APP_BRANCH;
			$dataSession["user"]	= $objUser;
			$objRole				= new \stdClass();
			$objRole->roleID		= APP_ROL_SUPERADMIN;
			$dataSession["role"]	= $objRole;

			//Buscar ordenes de taller sin referencia cuya nextVisit se cumple en 5 dias
			$objList		= $this->Transaction_Master_Model->getProgrammingOrdenTallerToRequest($companyID);

			if (!$objList || count($objList) <= 0) {
				echo "SUCCESS (sin ordenes por requerir)";
				return;
			}

			//Instanciar el controlador de taller para reutilizar la logica central
			$ctrlTaller		= new \App\Controllers\app_purchase_taller();

			$creadas		= 0;
			$errores		= 0;
			foreach ($objList as $orden) {
				try {
					$nota		= $orden->reference1; //Nota de la orden anterior
					$problema	= "generado automaticamente";
					$nextVisit	= $orden->nextVisit;

					$ctrlTaller->createOrdenTallerFromExisting($dataSession, $orden->transactionMasterID, $nextVisit, $problema, $nota);
					$creadas++;
				} catch (\Exception $exItem) {
					$errores++;
					log_message('error', '[crearRequetTaller] Error en orden ' . $orden->transactionMasterID . ': ' . $exItem->getLine() . " " . $exItem->getMessage());
				}
			}

			echo "SUCCESS (creadas: " . $creadas . ", errores: " . $errores . ")";

		} catch (\Exception $ex) {
			log_message('error', '[crearRequetTaller] Error: ' . $ex->getLine() . " " . $ex->getMessage());
			echo "ERROR: " . $ex->getMessage();
		}
	}

}
