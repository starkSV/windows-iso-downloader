<?php
declare(strict_types=1);

/** Link ISO bản dùng thử (Windows Server / Windows 11 Enterprise) lấy từ Microsoft Evaluation Center. */
class EvalCenter
{
    public const PRODUCTS = [
        'server-2025' => ['name' => 'Windows Server 2025', 'url' => 'https://www.microsoft.com/en-us/evalcenter/download-windows-server-2025'],
        'server-2022' => ['name' => 'Windows Server 2022', 'url' => 'https://www.microsoft.com/en-us/evalcenter/download-windows-server-2022'],
        'server-2019' => ['name' => 'Windows Server 2019', 'url' => 'https://www.microsoft.com/en-us/evalcenter/download-windows-server-2019'],
        'server-2016' => ['name' => 'Windows Server 2016', 'url' => 'https://www.microsoft.com/en-us/evalcenter/download-windows-server-2016'],
        'win11-ent' => ['name' => 'Windows 11 Enterprise', 'url' => 'https://www.microsoft.com/en-us/evalcenter/download-windows-11-enterprise'],
    ];

    public function __construct(private Http $http) {}

    /** @return list<array{arch:string,lang:string,url:string,file:string}> */
    public function fetch(string $slug): array
    {
        $page = $this->http->get(self::PRODUCTS[$slug]['url'], ['Accept' => 'text/html,application/xhtml+xml'], $none, 20, false);
        if ($page['status'] !== 200) {
            throw new MsdlException("Evaluation Center trả về HTTP {$page['status']}", 502);
        }
        $fw = self::extractFwlinks($page['body']);
        if (!$fw) {
            return [];
        }
        $final = $this->http->resolveRedirects($fw);
        $links = [];
        foreach ($final as $u) {
            if ($u === null || !Microsoft::isSafeDownloadUrl($u) || !str_contains(strtolower($u), '.iso')) {
                continue;
            }
            $links[] = ['arch' => self::arch($u), 'lang' => self::lang($u), 'url' => $u, 'file' => Microsoft::fileName($u)];
        }
        usort($links, static function (array $a, array $b): int {
            if ($a['lang'] === $b['lang']) {
                return strcmp($a['arch'], $b['arch']);
            }
            if ($a['lang'] === 'en-us') {
                return -1;
            }
            if ($b['lang'] === 'en-us') {
                return 1;
            }
            return strcmp($a['lang'], $b['lang']);
        });
        return $links;
    }

    /** @return list<string> các go.microsoft.com/fwlink duy nhất trong HTML */
    public static function extractFwlinks(string $html): array
    {
        preg_match_all('#https://go\.microsoft\.com/fwlink/[^"\'\s<>]+#', $html, $m);
        $seen = [];
        foreach ($m[0] as $raw) {
            $seen[html_entity_decode($raw, ENT_QUOTES | ENT_HTML5)] = true;
        }
        return array_keys($seen);
    }

    public static function arch(string $url): string
    {
        $l = strtolower($url);
        return str_contains($l, 'arm64') ? 'ARM64' : (str_contains($l, 'x64') ? 'x64' : (str_contains($l, 'x86') ? 'x86' : 'ISO'));
    }

    public static function lang(string $url): string
    {
        return preg_match('/_([a-z]{2}-[a-z]{2})\.iso$/', strtolower((string)parse_url($url, PHP_URL_PATH)), $m) ? $m[1] : '';
    }
}
