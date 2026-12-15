<?php
declare(strict_types=1);
/** Chạy: php tests/run.php   (không cần mạng, không cần PHPUnit) */

$app = dirname(__DIR__) . '/app';
require_once "$app/bootstrap.php";

$fail = 0;
function check(string $name, bool $ok): void
{
    global $fail;
    echo ($ok ? "  ok   " : "  FAIL ") . $name . "\n";
    $fail += $ok ? 0 : 1;
}

$tmp = sys_get_temp_dir() . '/msdl-test-' . bin2hex(random_bytes(4));
mkdir($tmp);
$cfg = ['sku_cache_ttl' => 3600, 'link_fallback_ttl' => 3600, 'eval_cache_ttl' => 3600, 'session_ttl' => 900,
    'neg_cache_ttl' => 60, 'lockdown_ttl' => 3600, 'connect_timeout' => 2, 'timeout' => 2, 'worker_url' => '', 'worker_secret' => ''];

echo "Hàm thuần\n";
check('safe url ok', Microsoft::isSafeDownloadUrl('https://software.download.prss.microsoft.com/a.iso?x=1'));
check('safe url: http bị chặn', !Microsoft::isSafeDownloadUrl('http://software.download.prss.microsoft.com/a.iso'));
check('safe url: domain lạ bị chặn', !Microsoft::isSafeDownloadUrl('https://evil.com/a.iso'));
check('safe url: giả mạo hậu tố bị chặn', !Microsoft::isSafeDownloadUrl('https://microsoft.com.evil.com/a.iso'));
check('safe url: javascript: bị chặn', !Microsoft::isSafeDownloadUrl('javascript:alert(1)'));
check('expiry P1', Microsoft::expiryOf('https://x.microsoft.com/a.iso?P1=1800000000') === gmdate('c', 1800000000));
check('expiry se', Microsoft::expiryOf('https://x.microsoft.com/a.iso?se=2030-01-02T03:04:05Z') === '2030-01-02T03:04:05+00:00');
check('expiry none', Microsoft::expiryOf('https://x.microsoft.com/a.iso') === null);
check('arch type', Microsoft::archFromType(2) === 'ARM64' && Microsoft::archFromType(9) === 'type_9');
check('referer', str_contains(Microsoft::referer('3262'), 'windows11') && str_contains(Microsoft::referer('2618'), 'windows10ISO') && str_contains(Microsoft::referer('52'), 'windows8ISO'));
check('eval lang/arch', EvalCenter::lang('https://a.microsoft.com/x_x64FRE_en-us.iso') === 'en-us' && EvalCenter::arch('https://a/x_arm64.iso') === 'ARM64');
$fw = EvalCenter::extractFwlinks('<a href="https://go.microsoft.com/fwlink/?linkid=1&amp;clcid=0x409">a</a><a href="https://go.microsoft.com/fwlink/?linkid=1&amp;clcid=0x409">b</a>');
check('fwlink unescape + dedupe', $fw === ['https://go.microsoft.com/fwlink/?linkid=1&clcid=0x409']);

echo "Store / RateLimiter\n";
$store = new Store($tmp);
$store->set('x', 'k', ['a' => 1], time() + 60);
check('store roundtrip', $store->get('x', 'k')['v'] === ['a' => 1] && $store->fresh($store->get('x', 'k')));
$store->set('x', 'old', 1, time() - 5);
check('store hết hạn vẫn đọc được (stale)', $store->get('x', 'old') !== null && !$store->fresh($store->get('x', 'old')));
$rl = new RateLimiter($store, 0.0001, 3);
check('rate limit: 3 cho qua, thứ 4 chặn', $rl->allow('a') && $rl->allow('a') && $rl->allow('a') && !$rl->allow('a'));
check('rate limit: IP khác độc lập', $rl->allow('b'));

echo "Service (Microsoft giả)\n";
class FakeMs extends Microsoft
{
    public int $calls = 0;
    public ?MsdlException $fail = null;
    public function __construct() {}
    public function fetchLinks(string $p, string $s): array
    {
        $this->calls++;
        if ($this->fail) { throw $this->fail; }
        return ['links' => [['arch' => 'x64', 'url' => 'https://a.microsoft.com/a.iso', 'file' => 'a.iso']], 'expires' => gmdate('c', time() + 86400)];
    }
    public function fetchSkus(string $p): array
    {
        $this->calls++;
        if ($this->fail) { throw $this->fail; }
        return [['id' => '1', 'language' => 'English', 'name' => 'English']];
    }
}
$ms = new FakeMs();
$svc = new Service($ms, new EvalCenter(new Http($cfg)), $store, $cfg, ['10' => ['name' => 'x']]);

$r = $svc->links('10', '1', false);
check('link: lần 1 gọi Microsoft', $r['cache'] === 'fetched' && $ms->calls === 1);
$r = $svc->links('10', '1', false);
check('link: lần 2 từ cache, không gọi Microsoft', $r['cache'] === 'cached' && $ms->calls === 1);

$denied = 0;
$r = $svc->links('10', '1', true, function () use (&$denied) { $denied++; return false; });
check('force bị rate-limit → trả bản cache (stale), không gọi Microsoft', $r['cache'] === 'stale' && $ms->calls === 1 && $denied === 1);

$ms->fail = new MsdlException('Sentinel marked this request as rejected.', 429, MsdlException::SENTINEL);
$r = $svc->links('10', '1', true);
check('Sentinel khi force → phục vụ stale + lockdown', $r['cache'] === 'stale' && ($r['lockdown'] ?? false) === true && $ms->calls === 2);
$r = $svc->links('10', '1', true);
check('đang lockdown → không gọi Microsoft nữa', $ms->calls === 2 && ($r['lockdown'] ?? false));

try { $svc->links('10', '2', false); check('Sentinel không có cache → ném lỗi', false); }
catch (MsdlException $e) { check('Sentinel không có cache → ném lỗi SENTINEL', $e->kind === MsdlException::SENTINEL && $ms->calls === 3); }
try { $svc->links('10', '2', false); } catch (MsdlException $e) {}
check('lockdown theo key: key đó không bị gọi lại', $ms->calls === 3);

$ms->fail = new MsdlException('Rate', 429, MsdlException::RATE_LIMIT);
try { $svc->skus('10'); check('skus lỗi', false); } catch (MsdlException $e) { check('skus: lỗi rate-limit được ném', $e->kind === 'ratelimit'); }
$calls = $ms->calls;
try { $svc->skus('10'); } catch (MsdlException $e) {}
check('skus: negative cache chặn gọi lại', $ms->calls === $calls);

echo "Dữ liệu danh mục\n";
$cur = json_decode(file_get_contents("$app/data/products.json"), true);
$leg = json_decode(file_get_contents("$app/data/legacy.json"), true);
$arc = json_decode(file_get_contents("$app/data/archived.json"), true);
check('legacy.json hợp lệ và không trùng ID hiện hành', $leg && !array_intersect_key($leg, $cur) && count($leg) > 50);
check('mọi ID legacy là số + có cờ legacy', !array_filter(array_keys($leg), fn($k) => !ctype_digit((string)$k)) && !array_filter($leg, fn($p) => empty($p['legacy'])));
check('archived: chỉ trỏ tới https://os.click', $arc && !array_filter($arc, fn($p) => parse_url($p['url'], PHP_URL_SCHEME) !== 'https' || parse_url($p['url'], PHP_URL_HOST) !== 'os.click'));

echo "Auth\n";
$full = require "$app/config.php";
$acfg = $cfg + ['auth_users' => $full['auth_users'], 'session_lifetime' => 3600, 'login_max_fails' => 3, 'login_fail_window' => 600, 'login_lock_secs' => 600, 'storage_dir' => $tmp];
$auth = new Auth($acfg, $store);
check('config không chứa mật khẩu chữ thuần', !str_contains(file_get_contents("$app/config.php"), '@Hoang2008') && str_starts_with($full['auth_users']['hoang'], '$2y$'));
check('đúng mật khẩu → đăng nhập', password_verify('@Hoang2008', $full['auth_users']['hoang']));
check('sai mật khẩu → từ chối', !password_verify('@hoang2008', $full['auth_users']['hoang']));
$rc = new ReflectionMethod(Auth::class, 'recordFail'); $rc->setAccessible(true);
check('chưa khóa ban đầu', $auth->lockedFor('9.9.9.9') === 0);
$rc->invoke($auth, '9.9.9.9'); $rc->invoke($auth, '9.9.9.9');
check('2 lần sai: chưa khóa', $auth->lockedFor('9.9.9.9') === 0);
$rc->invoke($auth, '9.9.9.9');
check('3 lần sai: khóa tạm', $auth->lockedFor('9.9.9.9') > 0);
check('IP khác không bị khóa', $auth->lockedFor('8.8.8.8') === 0);

array_map('unlink', glob("$tmp/*/*") ?: []);
foreach (['cache', 'sessions', 'ratelimit'] as $d) { @rmdir("$tmp/$d"); }
@rmdir($tmp);
echo $fail === 0 ? "\nTất cả test đạt\n" : "\n$fail test lỗi\n";
exit($fail === 0 ? 0 : 1);
