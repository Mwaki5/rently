<?php

namespace App\Http\Middleware;

use App\Support\TrustedProxies as TrustedProxyConfig;
use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

class TrustedProxies extends Middleware
{
    /**
     * Trust only the proxy addresses configured in app.trusted_proxies.
     */
    protected function setTrustedProxyIpAddresses(Request $request): void
    {
        $proxies = TrustedProxyConfig::resolve(config('app.trusted_proxies'));

        if ($proxies === null) {
            return;
        }

        if ($proxies === '*') {
            $this->setTrustedProxyIpAddressesToTheCallingIp($request);

            return;
        }

        $this->setTrustedProxyIpAddressesToSpecificIps($request, $proxies);
    }
}
