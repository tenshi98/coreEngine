<?php
/*******************************************************************************************************************/
/*                                              Rutas para usuarios no logueados                                   */
/*******************************************************************************************************************/
/****************************** Plataforma ******************************/

//Login
$f3->route('GET  /',      'main->login');       //Vista - Login y Recuperar Contraseña
$f3->route('GET  /login', 'main->login');       //Vista - Login y Recuperar Contraseña
$f3->route('POST /login', 'miUsuario->login');  //POST - Login
$f3->route('GET  /captcha', 'main->captcha');   //Imagen captcha del login (si loginCaptchaEnabled)

//Recover password
$f3->route('POST /forgot', 'miUsuario->forgot');   //POST - Recuperar Contraseña

//Reset password (enlace recibido por correo)
$f3->route('GET  /reset-password', 'main->resetPassword');      //Vista - Definir nueva contraseña
$f3->route('POST /reset-password', 'miUsuario->resetPassword'); //POST - Definir nueva contraseña

/****************************** Asistente Correos ******************************/
// Paginas publicas con enlace firmado de un solo uso (specs/api.md §14)
$f3->route('GET /duda', 'asistenteCorreosDudaPublica->Mostrar');
$f3->route('POST /duda', 'asistenteCorreosDudaPublica->Responder');
$f3->route('GET /aviso', 'asistenteCorreosAvisoPublico->Mostrar');
$f3->route('POST /aviso', 'asistenteCorreosAvisoPublico->Votar');
$f3->route('GET /oauth/gmail', 'asistenteCorreosOauthPublico->Gmail');
$f3->route('GET /oauth/microsoft', 'asistenteCorreosOauthPublico->Microsoft');
