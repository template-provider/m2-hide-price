<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Test\Http;

use ArrayObject;
use CurlHandle;
use RuntimeException;

/**
 * A visitor of the test shop: a browser with its own cookies, or an API client with a token.
 */
final class Shop
{
    private const string FORM_KEY = 'abcdefghijklmnop';

    private readonly CurlHandle $curl;

    private ?string $token = null;

    private string $backendFormKey = '';

    public function __construct(private string $storeCode)
    {
        $this->curl = curl_init();
        curl_setopt_array($this->curl, [
            CURLOPT_COOKIEFILE => '',
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 300,
        ]);
    }

    /**
     * What dev/fixtures.php has written down.
     */
    public static function fixtures(): Response
    {
        $file = getenv('SHOP_FIXTURES');
        $json = false === $file ? false : file_get_contents($file);

        if (false === $json) {
            throw new RuntimeException('Run these tests with "dev/magento test".');
        }

        return new Response(200, [], $json);
    }

    public static function integration(string $storeCode = 'default'): self
    {
        $shop = new self($storeCode);
        $shop->token = self::fixtures()->text('integrationToken');

        return $shop;
    }

    public static function administrator(string $storeCode = 'default'): self
    {
        return (new self($storeCode))->withToken('admin', 'admin');
    }

    public static function backendUser(): self
    {
        $shop = new self('default');
        $shop->readFormKey($shop->backend('admin'));
        $page = $shop->backend('admin', ['login' => ['username' => 'admin', 'password' => 'Password-123']]);
        $shop->readFormKey($page);

        if (!str_contains($page->body, 'Sign Out')) {
            throw new RuntimeException('The login to the backend failed.');
        }

        return $shop;
    }

    public static function apiCustomer(string $email, string $storeCode = 'default'): self
    {
        return (new self($storeCode))->withToken('customer', $email);
    }

    public static function browserCustomer(string $email, string $storeCode = 'default'): self
    {
        $shop = new self($storeCode);
        $response = $shop->post('customer/account/loginPost/', [
            'login' => ['username' => $email, 'password' => 'Password-123'],
        ]);

        if (!str_contains($response->body, $email)) {
            throw new RuntimeException('The login of ' . $email . ' failed.');
        }

        return $shop;
    }

    /**
     * The same visitor, with the same cookies, in another store view.
     */
    public function in(string $storeCode): self
    {
        $shop = clone $this;
        $shop->storeCode = $storeCode;

        return $shop;
    }

    public function get(string $path): Response
    {
        return $this->send('GET', $this->url($this->storeCode . '/' . $path));
    }

    /**
     * A page of the backend, after the login of the administrator.
     *
     * @param array<string, mixed> $fields without them the page is only opened
     */
    public function backend(string $path, array $fields = []): Response
    {
        $url = $this->url('backend/' . $path);

        return [] === $fields
            ? $this->send('GET', $url)
            : $this->send('POST', $url, http_build_query($fields + ['form_key' => $this->backendFormKey]));
    }

    /**
     * @param array<string, mixed> $fields
     */
    public function post(string $path, array $fields): Response
    {
        curl_setopt($this->curl, CURLOPT_COOKIELIST, 'Set-Cookie: form_key=' . self::FORM_KEY . '; path=/; domain=localhost');

        return $this->send(
            'POST',
            $this->url($this->storeCode . '/' . $path),
            http_build_query($fields + ['form_key' => self::FORM_KEY]),
        );
    }

    /**
     * Changes the setting in the store views where dev/fixtures.php has switched it on.
     */
    public static function hidePrices(bool $isHidden): void
    {
        foreach (['default', 'no_price'] as $storeCode) {
            self::magento('config:set --scope=stores --scope-code=' . $storeCode . ' catalog/available/hide_price ' . (int) $isHidden);
        }

        self::magento('cache:flush');
    }

    /**
     * What a worker of the shop does with asynchronous requests; it ends when nothing is left.
     */
    public static function runConsumer(): void
    {
        self::magento('queue:consumers:start async.operations.all --max-messages=100');
    }

    /**
     * Without a request, see dev/place-order.php.
     *
     * @return array{int, string} exit code and the id of the order or the message
     */
    public static function placeOrder(string $area, int $cartId): array
    {
        exec('php ' . escapeshellarg(\dirname(__DIR__, 2) . '/dev/place-order.php') . ' ' . escapeshellarg($area) . ' ' . $cartId . ' 2>&1', $output, $exitCode);

        return [$exitCode, implode("\n", $output)];
    }

    /**
     * @param non-empty-string $method
     * @param array<mixed> $body
     * @param string $kind empty, "async/" or "async/bulk/"
     */
    public function rest(string $method, string $path, array $body = [], string $kind = ''): Response
    {
        return $this->send(
            $method,
            $this->url('rest/' . $this->storeCode . '/' . $kind . 'V1/' . $path),
            [] === $body ? '' : json_encode($body, JSON_THROW_ON_ERROR),
            ['Content-Type: application/json', 'Accept: application/json'],
        );
    }

    public function graphQl(string $query): Response
    {
        return $this->send(
            'POST',
            $this->url('graphql'),
            json_encode(['query' => $query], JSON_THROW_ON_ERROR),
            ['Content-Type: application/json', 'Store: ' . $this->storeCode],
        );
    }

    private static function magento(string $command): void
    {
        $shopDirectory = \dirname((string) getenv('SHOP_FIXTURES'), 2);
        exec('cd ' . escapeshellarg($shopDirectory) . ' && bin/magento ' . $command . ' 2>&1', $output, $exitCode);

        if (0 !== $exitCode) {
            throw new RuntimeException($command . ' failed: ' . implode("\n", $output));
        }
    }

    private function readFormKey(Response $page): void
    {
        preg_match('/FORM_KEY = \'(\w+)\'|name="form_key"[^>]* value="(\w+)"/', $page->body, $match);
        $this->backendFormKey = [] === $match ? throw new RuntimeException('The backend has sent no form key.') : end($match);
    }

    private function withToken(string $type, string $username): self
    {
        $this->token = $this->rest('POST', 'integration/' . $type . '/token', [
            'username' => $username,
            'password' => 'Password-123',
        ])->text();

        return $this;
    }

    /**
     * @return non-empty-string
     */
    private function url(string $path): string
    {
        return getenv('SHOP_URL') . '/' . $path;
    }

    /**
     * @param non-empty-string $method
     * @param non-empty-string $url
     * @param list<string> $headers
     */
    private function send(string $method, string $url, string $body = '', array $headers = []): Response
    {
        if (null !== $this->token) {
            $headers[] = 'Authorization: Bearer ' . $this->token;
        }

        /** @var ArrayObject<string, string> $responseHeaders */
        $responseHeaders = new ArrayObject();
        curl_setopt($this->curl, CURLOPT_URL, $url);
        curl_setopt($this->curl, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($this->curl, CURLOPT_CUSTOMREQUEST, null);
        curl_setopt($this->curl, CURLOPT_HTTPGET, true);

        if ('' !== $body || 'POST' === $method) {
            curl_setopt($this->curl, CURLOPT_POSTFIELDS, $body);
        }

        // only where needed: curl would keep this method when it follows a redirect
        if (!\in_array($method, ['GET', 'POST'], true)) {
            curl_setopt($this->curl, CURLOPT_CUSTOMREQUEST, $method);
        }

        curl_setopt($this->curl, CURLOPT_HEADERFUNCTION, static function (CurlHandle $curl, string $line) use ($responseHeaders): int {
            $parts = explode(':', $line, 2);

            if (isset($parts[1])) {
                $responseHeaders[strtolower($parts[0])] = trim($parts[1]);
            }

            return \strlen($line);
        });

        $content = curl_exec($this->curl);

        if (!\is_string($content)) {
            throw new RuntimeException($method . ' ' . $url . ': ' . curl_error($this->curl));
        }

        return new Response(curl_getinfo($this->curl, CURLINFO_RESPONSE_CODE), $responseHeaders->getArrayCopy(), $content);
    }
}
