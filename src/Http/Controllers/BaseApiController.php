<?php

/**
 * @author Doğan GÖKÇE <iletisim@dogangokce.com>
 * @project Bipanel CMS API
 * @description Bu dosya, API işlevlerinin sorunsuz çalışması için özel olarak geliştirilmiş bağlantı noktalarını ve temel sınıfları yönetir. Tüm modül Bipanel'e özgü olarak yapılandırılmıştır.
 */

namespace Bipanel\Api\Http\Controllers;

use Bipanel\Base\Http\Controllers\BaseController;

/**
 * Tüm API bağlantı noktaları için temel API Denetleyicisi
 *
 * Bu denetleyici, tüm API denetleyicileri için temel görevi görür.
 * API etkin/devre dışı durumu ApiEnabledMiddleware tarafından işlenir,
 * bu nedenle bireysel denetleyicilerin bunu kontrol etmesi gerekmez.
 */
class BaseApiController extends BaseController
{
    // API kontrolcüleri için temel işlevsellik
    // API etkinlik kontrolü ara yazılım (middleware) tarafından gerçekleştirilir
}

