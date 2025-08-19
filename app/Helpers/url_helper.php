<?php

if (! function_exists('route')) {
    function route(string $name, ...$params)
    {
        try {
            $url = site_url(route_to($name, ...$params));
            $url = preg_replace('#/(0|null)$#', '', $url);
        } catch (\Throwable $th) {
            $url = '#';
        }

        return $url;
    }
}
