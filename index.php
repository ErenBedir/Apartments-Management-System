<?php
// Sunucunun kök dizini depo köküyse ziyaretçiyi public/ klasörüne yönlendirir.
// En iyisi alan adının kök dizinini doğrudan public/ klasörüne bağlamaktır.
header('Location: public/');
exit;
