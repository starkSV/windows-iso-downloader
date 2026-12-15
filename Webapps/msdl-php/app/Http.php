<?php
declare(strict_types=1);

/** HTTP client (cURL) với cookie jar thủ công — không ràng buộc domain, giống simpleCookieJar của bản Go. */
final class Http
{
    public const UA = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';

    public function __construct(private array $cfg) {}

    /**
     * @param array<string,string> $cookies  (truyền tham chiếu) name => value
     * @return array{status:int,body:string}
     */
    public function get(string $url, array $headers = [], ?array &$cookies = null, ?int $timeout = null, bool $viaWorker = true): array
    {
        $ch = curl_init($viaWorker ? $this->wrap($url) : $url);
        $respHeaders = [];
        $hdr = ['User-Agent: ' . self::UA];
        foreach ($headers as $k => $v) {
            $hdr[] = "$k: $v";
        }
        if ($viaWorker && ($this->cfg['worker_secret'] ?? '') !== '' && ($this->cfg['worker_url'] ?? '') !== '') {
            $hdr[] = 'X-Worker-Secret: ' . $this->cfg['worker_secret'];
        }
        if ($cookies) {
            $pairs = [];
            foreach ($cookies as $n => $v) {
                $pairs[] = "$n=$v";
            }
            $hdr[] = 'Cookie: ' . implode('; ', $pairs);
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $hdr,
            CURLOPT_CONNECTTIMEOUT => (int)$this->cfg['connect_timeout'],
            CURLOPT_TIMEOUT => $timeout ?? (int)$this->cfg['timeout'],
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_ENCODING => '',
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_HEADERFUNCTION => static function ($c, string $line) use (&$respHeaders): int {
                $respHeaders[] = $line;
                return strlen($line);
            },
        ]);
        $body = curl_exec($ch);
        $err = curl_error($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($body === false) {
            throw new MsdlException('Không kết nối được tới Microsoft: ' . $err, 502);
        }
        if ($cookies !== null) {
            foreach ($respHeaders as $line) {
                if (stripos($line, 'set-cookie:') === 0) {
                    $first = trim(explode(';', substr($line, 11), 2)[0]);
                    if (str_contains($first, '=')) {
                        [$n, $v] = explode('=', $first, 2);
                        $cookies[trim($n)] = $v;
                    }
                }
            }
        }
        return ['status' => $status, 'body' => (string)$body];
    }

    /**
     * Đi theo redirect thủ công (tối đa 6 bước, chỉ https) và trả về URL cuối cùng.
     * Dùng cho go.microsoft.com/fwlink → liên kết ISO thật.
     */
    public function resolveRedirects(array $urls, int $timeout = 12): array
    {
        $out = array_fill_keys(array_keys($urls), null);
        $cur = $urls;
        for ($hop = 0; $hop < 6 && $cur; $hop++) {
            $mh = curl_multi_init();
            $handles = [];
            foreach ($cur as $i => $u) {
                $ch = curl_init($u);
                curl_setopt_array($ch, [
                    CURLOPT_NOBODY => true,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_HEADER => true,
                    CURLOPT_FOLLOWLOCATION => false,
                    CURLOPT_USERAGENT => self::UA,
                    CURLOPT_CONNECTTIMEOUT => 8,
                    CURLOPT_TIMEOUT => $timeout,
                    CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
                ]);
                curl_multi_add_handle($mh, $ch);
                $handles[$i] = $ch;
            }
            do {
                $st = curl_multi_exec($mh, $active);
                if ($active) {
                    curl_multi_select($mh, 1.0);
                }
            } while ($active && $st === CURLM_OK);
            $next = [];
            foreach ($handles as $i => $ch) {
                $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
                $loc = (string)curl_getinfo($ch, CURLINFO_REDIRECT_URL);
                if ($code >= 300 && $code < 400 && $loc !== '' && str_starts_with($loc, 'https://')) {
                    $next[$i] = $loc;
                    $out[$i] = $loc;
                } elseif ($code >= 200 && $code < 400) {
                    $out[$i] = $cur[$i];
                }
                curl_multi_remove_handle($mh, $ch);
                curl_close($ch);
            }
            curl_multi_close($mh);
            $cur = $next;
        }
        return $out;
    }

    /** Ghi lại URL qua Cloudflare Worker (nếu cấu hình) — cùng quy ước với proxyURL() của bản Go. */
    private function wrap(string $msUrl): string
    {
        $base = (string)($this->cfg['worker_url'] ?? '');
        if ($base === '') {
            return $msUrl;
        }
        $p = parse_url($msUrl);
        $w = parse_url($base);
        if (!$p || !$w || empty($p['host']) || empty($w['host'])) {
            return $msUrl;
        }
        parse_str($p['query'] ?? '', $q);
        $q['host'] = $p['host'];
        $port = isset($w['port']) ? ':' . $w['port'] : '';
        return ($w['scheme'] ?? 'https') . '://' . $w['host'] . $port . ($p['path'] ?? '/') . '?' . http_build_query($q, '', '&', PHP_QUERY_RFC3986);
    }
}
