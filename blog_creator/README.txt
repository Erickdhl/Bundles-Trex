INSTALACION:
-Los archivos del modulo se deben copiar en la ruta modules/custom/blog_creator
 despues de esto se debe ir a la instalación de extenciones de drupal y desde ahi instalar el blog ya dar permisos a toro tipo de usuarios si se desea
 por defecto solo un admin puede usar este modulo
-Antes de instalar el modulo se tiene que agregar la siguientes configuraciones al archivo setting.php en sites/default/settings.php


//key de aplicación de pexel donde busca la imágenes
$settings['pexels_api_key'] = 'a4$"#$Prueba';
//conexion a la base de datos que se consume para generar blogs, asigna sus valores reales, estas base de datos son blog en español e ingles
$settings['db_host'] = '33.133.133.155';
$settings['db_user'] = 'user;
$settings['db_pass'] = 'clave';
$settings['db_name_es'] = 'scraping_blogs';  
$settings['db_name_en'] = 'scraping_blogs_en';


Tambien se necesita agregar configuraciones en el contrab para que el cron pueda ejecutar las configuraciones a las horas indicadas, si no existen: 
usar usuario www data normalmente para configurar ya que tiene todos los permisos

sudo crontab -u www-data -e -> para verificar si existen comandos agregados

sudo crontab -u www-data -e -> para agregar 
la linea siguiente hace que se ejecute el proceso de programación de blogs:
*/30 * * * * /bin/bash /var/www/inca-trail.com/vendor/bin/drush cron -r /var/www/inca-trail.com >> /tmp/drupal-cron.log 2>&1 -> para el progamar blog
la siguiente linea se encarga de ejecutar la generación de blogs en un lapso de 7 minutos en segundo plano:
*/7 * * * * /bin/bash /var/www/inca-trail.com/vendor/bin/drush queue:run blog_creator_generate_blog -r /var/www/inca-trail.com --yes >> /tmp/queue-blog.log 2>&1 -> para el 

esta configuración es la que se encarga de poder ejecutar los procesos de creación sin estos no se ejecutara nada aunque se instale el modulo.
______________________________________________________________________________________________________________________________________________
Al instalar el modulo correctamente aparecera sus funciones en el apartado de configuracion, con la pestaña "Blog Creator" una para generar blog, otra para programar blog y la ultima para agrega configuracion
en configuracion se puede agregar la key de OpenAI que se usara

Tambien se crea un carpetas por defecto en sites/default/files/blog_creator que contiene archivos temporales para la creación de blogs 
sites/default/files/blog_images donde se guardan todas la imagene de lo blogs
