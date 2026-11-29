<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Agrega el ícono de posMe (favicon) a toda página HTML que no lo declare.
 *
 * Muchas vistas independientes (reportes view_a_disemp, impresiones, editores,
 * páginas de error) traen su propio <head> sin <link rel="icon">, por lo que la
 * pestaña del navegador quedaba sin ícono. Este filtro "after" lo inserta antes
 * de </head> solo cuando la respuesta es HTML y aún no tiene uno.
 */
class FaviconFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        return null;
    }

    /**
     * Inserta el favicon en respuestas HTML que no lo tengan.
     *
     * @param RequestInterface  $request
     * @param ResponseInterface $response
     * @param array|null        $arguments
     * @return ResponseInterface|null
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $contentType = $response->getHeaderLine('Content-Type');
        if ($contentType !== '' && stripos($contentType, 'text/html') === false) {
            return null;
        }

        $body = $response->getBody();
        if (!is_string($body) || $body === '') {
            return null;
        }

        // Solo documentos con </head> y sin un ícono ya declarado
        $posHead = stripos($body, '</head>');
        if ($posHead === false || preg_match('/rel\s*=\s*["\']?(shortcut\s+)?icon/i', $body)) {
            return null;
        }

        $baseUrl = defined('APP_URL_RESOURCE_CSS_JS') ? APP_URL_RESOURCE_CSS_JS : rtrim(base_url(), '/');
        $link    = '<link rel="shortcut icon" href="' . $baseUrl . '/resource/theme-genyx/images/ico/favicon.ico">' . "\n";

        $response->setBody(substr_replace($body, $link, $posHead, 0));

        return $response;
    }
}
