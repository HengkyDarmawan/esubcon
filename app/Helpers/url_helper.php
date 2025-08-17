<?php

if (! function_exists('route')) {
    function route(string $name, ...$params)
    {
        $url = site_url(route_to($name, ...$params));

        $url = preg_replace('#/(0|null)$#', '', $url);

        return $url;
    }
}
