<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Http\Request;

class TrackingService
{
    public const DEFAULT_PLAUSIBLE_SCRIPT_URL = 'https://plausible.io/js/script.js';

    public const DEFAULT_UMAMI_SCRIPT_URL = 'https://cloud.umami.is/script.js';

    public function shouldTrack(?Request $request = null): bool
    {
        if (! SiteSetting::bool('tracking_enabled', true)) {
            return false;
        }

        if (SiteSetting::bool('tracking_only_production', false) && ! app()->environment('production')) {
            return false;
        }

        $adminPath = config('app.admin_path');
        if ($request !== null && $request->is('admin', 'admin/*', $adminPath, $adminPath.'/*', 'livewire', 'livewire/*', 'api', 'api/*', 'up')) {
            return false;
        }

        if (SiteSetting::bool('tracking_exclude_private_routes', true) && $request !== null && $request->is('connexion', 'inscription', 'deconnexion', 'verifier-email', 'verifier-email/*', 'mot-de-passe-oublie', 'reinitialiser-mot-de-passe', 'reinitialiser-mot-de-passe/*', 'auth/*', 'mon-espace', 'mon-espace/*', 'proposition', 'proposition/*', 'cv/partage', 'cv/partage/*')) {
            return false;
        }

        if (SiteSetting::bool('tracking_exclude_admins', true) && auth()->check() && (bool) auth()->user()?->is_admin) {
            return false;
        }

        return true;
    }

    /**
     * @return list<string>
     */
    public function activeTools(): array
    {
        $tools = [];

        if ($this->gtmId() !== null) {
            $tools[] = 'Google Tag Manager';
        }
        if ($this->ga4Id() !== null) {
            $tools[] = 'Google Analytics 4';
        }
        if ($this->googleAdsId() !== null) {
            $tools[] = 'Google Ads';
        }
        if ($this->clarityId() !== null) {
            $tools[] = 'Microsoft Clarity';
        }
        if ($this->metaPixelId() !== null) {
            $tools[] = 'Meta Pixel';
        }
        if ($this->tiktokPixelId() !== null) {
            $tools[] = 'TikTok Pixel';
        }
        if ($this->linkedinPartnerId() !== null) {
            $tools[] = 'LinkedIn Insight Tag';
        }
        if ($this->hotjarId() !== null) {
            $tools[] = 'Hotjar';
        }
        if ($this->plausibleDomain() !== null && $this->plausibleScriptUrl() !== null) {
            $tools[] = 'Plausible Analytics';
        }
        if ($this->umamiWebsiteId() !== null && $this->umamiScriptUrl() !== null) {
            $tools[] = 'Umami Analytics';
        }

        return $tools;
    }

    public function headHtml(?Request $request = null): string
    {
        if (! $this->shouldTrack($request)) {
            return '';
        }

        $chunks = [];

        if (($gtmId = $this->gtmId()) !== null) {
            $gtmJs = $this->jsString($gtmId);
            $chunks[] = <<<HTML
<!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer',{$gtmJs});</script>
<!-- End Google Tag Manager -->
HTML;
        }

        $ga4Id = $this->ga4Id();
        $googleAdsId = $this->googleAdsId();
        if ($ga4Id !== null || $googleAdsId !== null) {
            $primaryGtagId = $ga4Id ?? $googleAdsId;
            $primaryGtagAttr = e($primaryGtagId);
            $configLines = [];
            if ($ga4Id !== null) {
                $configLines[] = '  gtag(\'config\', '.$this->jsString($ga4Id).');';
            }
            if ($googleAdsId !== null) {
                $configLines[] = '  gtag(\'config\', '.$this->jsString($googleAdsId).');';
            }
            $configs = implode("\n", $configLines);
            $chunks[] = <<<HTML
<!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id={$primaryGtagAttr}"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
{$configs}
</script>
HTML;
        }

        if (($clarityId = $this->clarityId()) !== null) {
            $clarityJs = $this->jsString($clarityId);
            $chunks[] = <<<HTML
<!-- Microsoft Clarity -->
<script type="text/javascript">
  (function(c,l,a,r,i,t,y){
    c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};
    t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;
    y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);
  })(window, document, "clarity", "script", {$clarityJs});
</script>
HTML;
        }

        if (($metaPixelId = $this->metaPixelId()) !== null) {
            $metaJs = $this->jsString($metaPixelId);
            $chunks[] = <<<HTML
<!-- Meta Pixel Code -->
<script>
  !function(f,b,e,v,n,t,s)
  {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
  n.callMethod.apply(n,arguments):n.queue.push(arguments)};
  if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
  n.queue=[];t=b.createElement(e);t.async=!0;
  t.src=v;s=b.getElementsByTagName(e)[0];
  s.parentNode.insertBefore(t,s)}(window, document,'script',
  'https://connect.facebook.net/en_US/fbevents.js');
  fbq('init', {$metaJs});
  fbq('track', 'PageView');
</script>
<!-- End Meta Pixel Code -->
HTML;
        }

        if (($tiktokPixelId = $this->tiktokPixelId()) !== null) {
            $tiktokJs = $this->jsString($tiktokPixelId);
            $chunks[] = <<<HTML
<!-- TikTok Pixel Code -->
<script>
  !function (w, d, t) {
    w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie","holdConsent","revokeConsent","grantConsent"],ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e},ttq.load=function(e,n){var r="https://analytics.tiktok.com/i18n/pixel/events.js",o=n&&n.partner;ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=r,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};n=document.createElement("script");n.type="text/javascript",n.async=!0,n.src=r+"?sdkid="+e+"&lib="+t;e=document.getElementsByTagName("script")[0];e.parentNode.insertBefore(n,e)};
    ttq.load({$tiktokJs});
    ttq.page();
  }(window, document, 'ttq');
</script>
<!-- End TikTok Pixel Code -->
HTML;
        }

        if (($linkedinPartnerId = $this->linkedinPartnerId()) !== null) {
            $linkedinJs = $this->jsString($linkedinPartnerId);
            $chunks[] = <<<HTML
<!-- LinkedIn Insight Tag -->
<script type="text/javascript">
  _linkedin_partner_id = {$linkedinJs};
  window._linkedin_data_partner_ids = window._linkedin_data_partner_ids || [];
  window._linkedin_data_partner_ids.push(_linkedin_partner_id);
</script>
<script type="text/javascript">
  (function(l) {
    if (!l){window.lintrk = function(a,b){window.lintrk.q.push([a,b])};
    window.lintrk.q=[]}
    var s = document.getElementsByTagName("script")[0];
    var b = document.createElement("script");
    b.type = "text/javascript";b.async = true;
    b.src = "https://snap.licdn.com/li.lms-analytics/insight.min.js";
    s.parentNode.insertBefore(b, s);})(window.lintrk);
</script>
<!-- End LinkedIn Insight Tag -->
HTML;
        }

        if (($hotjarId = $this->hotjarId()) !== null) {
            $hotjarJs = $this->jsString((int) $hotjarId);
            $chunks[] = <<<HTML
<!-- Hotjar Tracking Code -->
<script>
  (function(h,o,t,j,a,r){
    h.hj=h.hj||function(){(h.hj.q=h.hj.q||[]).push(arguments)};
    h._hjSettings={hjid:{$hotjarJs},hjsv:6};
    a=o.getElementsByTagName('head')[0];
    r=o.createElement('script');r.async=1;
    r.src=t+h._hjSettings.hjid+j+h._hjSettings.hjsv;
    a.appendChild(r);
  })(window,document,'https://static.hotjar.com/c/hotjar-','.js?sv=');
</script>
<!-- End Hotjar Tracking Code -->
HTML;
        }

        $plausibleDomain = $this->plausibleDomain();
        $plausibleScriptUrl = $this->plausibleScriptUrl();
        if ($plausibleDomain !== null && $plausibleScriptUrl !== null) {
            $domainAttr = e($plausibleDomain);
            $scriptUrlAttr = e($plausibleScriptUrl);
            $chunks[] = <<<HTML
<!-- Plausible Analytics -->
<script defer data-domain="{$domainAttr}" src="{$scriptUrlAttr}"></script>
HTML;
        }

        $umamiWebsiteId = $this->umamiWebsiteId();
        $umamiScriptUrl = $this->umamiScriptUrl();
        if ($umamiWebsiteId !== null && $umamiScriptUrl !== null) {
            $websiteIdAttr = e($umamiWebsiteId);
            $scriptUrlAttr = e($umamiScriptUrl);
            $chunks[] = <<<HTML
<!-- Umami Analytics -->
<script defer src="{$scriptUrlAttr}" data-website-id="{$websiteIdAttr}"></script>
HTML;
        }

        $customHead = trim((string) SiteSetting::get('head_scripts', ''));
        if ($customHead !== '') {
            $chunks[] = $customHead;
        }

        return implode("\n", $chunks);
    }

    public function bodyStartHtml(?Request $request = null): string
    {
        if (! $this->shouldTrack($request)) {
            return '';
        }

        $chunks = [];

        if (($gtmId = $this->gtmId()) !== null) {
            $gtmAttr = e($gtmId);
            $chunks[] = <<<HTML
<!-- Google Tag Manager (noscript) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={$gtmAttr}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->
HTML;
        }

        if (($metaPixelId = $this->metaPixelId()) !== null) {
            $metaAttr = e($metaPixelId);
            $chunks[] = <<<HTML
<noscript><img height="1" width="1" style="display:none" src="https://www.facebook.com/tr?id={$metaAttr}&amp;ev=PageView&amp;noscript=1" alt=""></noscript>
HTML;
        }

        if (($linkedinPartnerId = $this->linkedinPartnerId()) !== null) {
            $linkedinAttr = e($linkedinPartnerId);
            $chunks[] = <<<HTML
<noscript><img height="1" width="1" style="display:none;" alt="" src="https://px.ads.linkedin.com/collect/?pid={$linkedinAttr}&amp;fmt=gif"></noscript>
HTML;
        }

        $customBodyStart = trim((string) SiteSetting::get('body_start_scripts', ''));
        if ($customBodyStart !== '') {
            $chunks[] = $customBodyStart;
        }

        return implode("\n", $chunks);
    }

    public function bodyEndHtml(?Request $request = null): string
    {
        if (! $this->shouldTrack($request)) {
            return '';
        }

        $customBodyEnd = trim((string) SiteSetting::get('body_end_scripts', ''));

        return $customBodyEnd;
    }

    private function clarityId(): ?string
    {
        return $this->matchPattern(SiteSetting::get('tracking_clarity_id', ''), '/^[A-Za-z0-9]{6,20}$/');
    }

    private function metaPixelId(): ?string
    {
        return $this->matchPattern(SiteSetting::get('tracking_meta_pixel_id', ''), '/^[0-9]{8,20}$/');
    }

    private function ga4Id(): ?string
    {
        $id = $this->matchPattern(SiteSetting::get('tracking_ga4_id', ''), '/^G-[A-Z0-9]{6,16}$/i');

        return $id !== null ? strtoupper($id) : null;
    }

    private function gtmId(): ?string
    {
        $id = $this->matchPattern(SiteSetting::get('tracking_gtm_id', ''), '/^GTM-[A-Z0-9]{5,12}$/i');

        return $id !== null ? strtoupper($id) : null;
    }

    private function googleAdsId(): ?string
    {
        $id = $this->matchPattern(SiteSetting::get('tracking_google_ads_id', ''), '/^AW-[0-9]{6,15}$/i');

        return $id !== null ? strtoupper($id) : null;
    }

    private function tiktokPixelId(): ?string
    {
        return $this->matchPattern(SiteSetting::get('tracking_tiktok_pixel_id', ''), '/^[A-Za-z0-9]{10,30}$/');
    }

    private function linkedinPartnerId(): ?string
    {
        return $this->matchPattern(SiteSetting::get('tracking_linkedin_partner_id', ''), '/^[0-9]{4,15}$/');
    }

    private function hotjarId(): ?string
    {
        return $this->matchPattern(SiteSetting::get('tracking_hotjar_id', ''), '/^[0-9]{5,12}$/');
    }

    private function plausibleDomain(): ?string
    {
        $domain = $this->matchPattern(
            SiteSetting::get('tracking_plausible_domain', ''),
            '/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]*[a-z0-9])?)+$/i'
        );

        return $domain !== null ? strtolower($domain) : null;
    }

    private function plausibleScriptUrl(): ?string
    {
        $raw = trim((string) SiteSetting::get('tracking_plausible_script_url', ''));
        if ($raw === '') {
            return self::DEFAULT_PLAUSIBLE_SCRIPT_URL;
        }

        if (! filter_var($raw, FILTER_VALIDATE_URL)) {
            return null;
        }

        if (! str_starts_with(strtolower($raw), 'https://')) {
            return null;
        }

        return $raw;
    }

    private function umamiWebsiteId(): ?string
    {
        $id = $this->matchPattern(
            SiteSetting::get('tracking_umami_website_id', ''),
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i'
        );

        return $id !== null ? strtolower($id) : null;
    }

    private function umamiScriptUrl(): ?string
    {
        $raw = trim((string) SiteSetting::get('tracking_umami_script_url', ''));
        if ($raw === '') {
            return self::DEFAULT_UMAMI_SCRIPT_URL;
        }

        if (! filter_var($raw, FILTER_VALIDATE_URL)) {
            return null;
        }

        if (! str_starts_with(strtolower($raw), 'https://')) {
            return null;
        }

        return $raw;
    }

    private function matchPattern(mixed $value, string $pattern): ?string
    {
        $trimmed = trim((string) ($value ?? ''));
        if ($trimmed === '') {
            return null;
        }

        return preg_match($pattern, $trimmed) === 1 ? $trimmed : null;
    }

    private function jsString(string|int $value): string
    {
        return (string) json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }
}
