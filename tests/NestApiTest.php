<?php

declare(strict_types=1);

namespace NestApi\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response as HttpResponse;
use InvalidArgumentException;
use LogicException;
use NestApi\Exception\ApiException;
use NestApi\Exception\BadRequestException;
use NestApi\Exception\EmptyAnswerException;
use NestApi\Exception\ForbiddenException;
use NestApi\Exception\ServerException;
use NestApi\Exception\ServiceOrResultNotFoundException;
use NestApi\Exception\TransportException;
use NestApi\Exception\UnauthorizedException;
use NestApi\Exception\UpstreamUnavailableException;
use NestApi\Exception\ValidationException;
use NestApi\Http\Response;
use NestApi\NestApi;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use ReflectionProperty;
use Throwable;

final class FakeClient implements ClientInterface
{
    /** @var list<RequestInterface> */
    public array $requests = [];

    public function __construct(private ResponseInterface|Throwable $result)
    {
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;

        if ($this->result instanceof Throwable) {
            throw $this->result;
        }

        return $this->result;
    }
}

final class NestApiTest extends TestCase
{
    private const OK = '{"success":true,"data":{"bmi":22.86,"input":{"age":30,"note":null},"items":[{"id":7}]},"meta":{"page":2},"source":{"name":"NestAPI","version":"1.0.1"}}';

    private FakeClient $client;

    private function api(string $body = self::OK, int $status = 200, int $version = 1): NestApi
    {
        $this->client = new FakeClient(new HttpResponse($status, [], $body));

        return new NestApi(version: $version, client: $this->client);
    }

    private function lastUrl(): string
    {
        return (string) end($this->client->requests)->getUri();
    }

    private function queryOf(callable $send): string
    {
        $send($this->api());

        return end($this->client->requests)->getUri()->getQuery();
    }

    // Routing

    /** @return array<string, array{string, int}> */
    public static function routes(): array
    {
        return [
            'v1 joke' => ['joke', 1],
            'v1 fal hafez' => ['fal-hafez', 1],
            'v1 cafe bazaar search' => ['search-cafebazaar', 1],
            'v1 alanchand' => ['alanchand', 1],
            'v1 gold rate' => ['gold-rate', 1],
            'v1 iran jib' => ['iran-jib', 1],
            'v1 footballi' => ['footballi', 1],
            'v1 ai signature' => ['ai-signature-generation', 1],
            'v1 ascii art' => ['ascii-art-generation', 1],
            'v1 font generation' => ['font-generation', 1],
            'v1 chat ai' => ['chat-ai', 1],
            'v1 google translate' => ['google-translate', 1],
            'v1 instagram analyzer' => ['instagram-analyzer', 1],
            'v1 bmi' => ['bmi', 1],
            'v1 pinterest downloader' => ['pinterest-downloader', 1],
            'v1 instagram downloader' => ['instagram-downloader', 1],
            'v1 soundcloud downloader' => ['soundcloud-downloader', 1],
            'v1 soundcloud search' => ['search-soundcloud', 1],
            'v1 spotify downloader' => ['spotify-downloader', 1],
            'v1 instagram profile viewer' => ['instagram-profile-viewer', 1],
            'v1 ip info' => ['ip-info', 1],
            'v1 mobile search' => ['search-mobile', 1],
            'v1 myket search' => ['search-myket', 1],
            'v1 basalam search' => ['search-basalam', 1],
            'v1 digikala search' => ['search-digikala', 1],
            'v1 divar search' => ['search-divar', 1],
            'v1 shazam search' => ['search-shazam', 1],
            'v1 uptvs search' => ['search-uptvs', 1],
            'v1 youtube search' => ['search-youtube', 1],
            'v1 number to words' => ['number-to-words', 1],
            'v1 prayer times' => ['prayer-times', 1],
            'v1 qrcode' => ['qrcode', 1],
            'v1 random quote' => ['random-quote', 1],
            'v1 remove background' => ['remove-bg', 1],
            'v1 text scanner' => ['text-scanner', 1],
            'v1 text to speech' => ['text-to-speech', 1],
            'v1 tgju crypto' => ['tgju-crypto', 1],
            'v1 tipax tracking' => ['tipax-tracking', 1],
            'v1 vajehyab' => ['vajehyab', 1],
            'v1 wallet check' => ['wallet-check', 1],
            'v1 random wallpaper' => ['wallpaper-random', 1],
            'v1 weather' => ['weather', 1],
            'v1 wikipedia' => ['wikipedia', 1],
            'v1 wispr flow' => ['wispr-flow', 1],
            'v1 youtube downloader' => ['youtube-downloader', 1],
            'v1 ahangify search' => ['search-ahangify', 1],
            'v1 domain info' => ['domain-info', 1],
            'v1 qr scanner' => ['qr-scanner', 1],
            'v1 tiktok downloader' => ['tiktok-downloader', 1],
            'v1 upscale image' => ['upscale-image', 1],
            'v2 instagram downloader' => ['instagram-downloader', 2],
            'v2 spotify downloader' => ['spotify-downloader', 2],
            'v2 youtube downloader' => ['youtube-downloader', 2],
            'v2 card inquiry' => ['card-tnquiry', 2],
        ];
    }

    #[DataProvider('routes')]
    public function testDocumentedRoutes(string $route, int $version): void
    {
        $this->api(version: $version)->call($route);

        self::assertSame("https://api.nestapi.ir/v{$version}/{$route}", $this->lastUrl());
        self::assertSame('POST', $this->client->requests[0]->getMethod());
    }

    /** @return array<string, array{string, string}> */
    public static function documentedDynamicRoutes(): array
    {
        return [
            'chat ai' => ['chatAi', 'chat-ai'],
            'ip info' => ['ipInfo', 'ip-info'],
            'shazam search' => ['searchShazam', 'search-shazam'],
            'soundcloud downloader' => ['soundcloudDownloader', 'soundcloud-downloader'],
            'mobile search' => ['searchMobile', 'search-mobile'],
        ];
    }

    #[DataProvider('documentedDynamicRoutes')]
    public function testMethodNameBecomesDocumentedRoute(string $method, string $route): void
    {
        $this->api()->$method();

        self::assertSame("https://api.nestapi.ir/v1/{$route}", $this->lastUrl());
        self::assertSame('POST', $this->client->requests[0]->getMethod());
    }

    public function testPrivateHelpersDoNotShadowServices(): void
    {
        $this->api()->buildUrl(a: 1);
        self::assertSame('https://api.nestapi.ir/v1/build-url?a=1', $this->lastUrl());

        $this->api()->parse();
        self::assertSame('https://api.nestapi.ir/v1/parse', $this->lastUrl());
    }

    // Parameters

    public function testNamedArguments(): void
    {
        $this->api()->bmi(age: 30, weight: 70, height: 175);

        self::assertSame('https://api.nestapi.ir/v1/bmi?age=30&weight=70&height=175', $this->lastUrl());
    }

    public function testArrayArgument(): void
    {
        $this->api()->bmi(['age' => 30, 'weight' => 70, 'height' => 175]);

        self::assertSame('https://api.nestapi.ir/v1/bmi?age=30&weight=70&height=175', $this->lastUrl());
    }

    public function testNamedArgumentsMayMatchInternalNames(): void
    {
        $query = $this->queryOf(fn (NestApi $api) => $api->foo(name: 'a', arguments: 'b', version: 3, key: 'c'));

        self::assertSame('name=a&arguments=b&version=3&key=c', $query);
    }

    /** @return array<string, array{list<mixed>}> */
    public static function unnamedArguments(): array
    {
        return [
            'scalars' => [[30, 70]],
            'one scalar' => [[30]],
            'null' => [[null]],
            'list array' => [[[30, 70]]],
            'two arrays' => [[['age' => 30], ['weight' => 70]]],
            'array then scalar' => [[['age' => 30], 70]],
        ];
    }

    /** @param list<mixed> $arguments */
    #[DataProvider('unnamedArguments')]
    public function testUnnamedArgumentsAreRejected(array $arguments): void
    {
        $api = $this->api();

        try {
            $api->bmi(...$arguments);
            self::fail('Expected InvalidArgumentException');
        } catch (InvalidArgumentException) {
            self::assertSame([], $this->client->requests);
        }
    }

    public function testMixingArrayAndNamedArgumentsIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->api()->bmi(['age' => 30], weight: 70);
    }

    public function testBooleansAreSentAsWords(): void
    {
        $query = $this->queryOf(fn (NestApi $api) => $api->foo(on: true, off: false));

        self::assertSame('on=true&off=false', $query);
    }

    public function testListsAreSentAsRepeatedKeys(): void
    {
        $query = $this->queryOf(fn (NestApi $api) => $api->foo(ids: [1, 2], flags: [true, false]));

        self::assertSame('ids=1&ids=2&flags=true&flags=false', $query);
    }

    public function testValuesAreEncodedAndNullsDropped(): void
    {
        $query = $this->queryOf(fn (NestApi $api) => $api->foo(q: 'a b&c=[0]=+', fa: 'سلام', none: null, zero: 0, float: 1.5));

        self::assertSame('q=a%20b%26c%3D%5B0%5D%3D%2B&fa=' . rawurlencode('سلام') . '&zero=0&float=1.5', $query);
    }

    // Public methods

    public function testCallUsesExactRoute(): void
    {
        $this->api()->call('search-mobile', ['q' => 'x']);
        self::assertSame('https://api.nestapi.ir/v1/search-mobile?q=x', $this->lastUrl());
    }

    public function testServiceNameCannotInjectIntoUrl(): void
    {
        $this->api()->call('a b?x=1#y', ['q' => 1]);

        self::assertSame('https://api.nestapi.ir/v1/a%20b%3Fx%3D1%23y?q=1', $this->lastUrl());
    }

    public function testRequestSendsMethodAndKeepsParamsInQuery(): void
    {
        $this->api()->request('post', 'search-mobile', ['q' => 'nestapi']);

        $request = $this->client->requests[0];
        self::assertSame('POST', $request->getMethod());
        self::assertSame('q=nestapi', $request->getUri()->getQuery());
        self::assertSame('', (string) $request->getBody());
    }

    public function testCallAndRequestRejectListParams(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->api()->call('bmi', [30, 70]);
    }

    // Version

    public function testDefaultVersionIsOne(): void
    {
        $this->api()->bmi();

        self::assertStringContainsString('/v1/bmi', $this->lastUrl());
    }

    public function testConstructorVersion(): void
    {
        $this->api(version: 2)->instagramDownloader();

        self::assertStringContainsString('/v2/instagram-downloader', $this->lastUrl());
    }

    public function testVersionReturnsCopyAndLeavesOriginalUnchanged(): void
    {
        $api = $this->api();
        $copy = $api->version(2);

        self::assertNotSame($api, $copy);

        $copy->instagramDownloader();
        self::assertStringContainsString('/v2/instagram-downloader', $this->lastUrl());

        $api->bmi();
        self::assertStringContainsString('/v1/bmi', $this->lastUrl());
    }

    /** @return array<string, array{int}> */
    public static function invalidVersions(): array
    {
        return ['zero' => [0], 'negative' => [-1]];
    }

    #[DataProvider('invalidVersions')]
    public function testInvalidVersionInConstructor(int $version): void
    {
        $this->expectException(InvalidArgumentException::class);

        new NestApi(version: $version);
    }

    #[DataProvider('invalidVersions')]
    public function testInvalidVersionInVersionMethod(int $version): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->api()->version($version);
    }

    public function testSourceVersionDoesNotAffectUrl(): void
    {
        $api = $this->api();

        $api->bmi();
        $api->bmi();

        self::assertStringContainsString('/v1/bmi', $this->lastUrl());
    }

    // Configuration

    public function testBaseUrlIsConfigurable(): void
    {
        $client = new FakeClient(new HttpResponse(200, [], self::OK));

        (new NestApi(baseUrl: 'https://example.test/proxy/', client: $client))->bmi();

        self::assertSame('https://example.test/proxy/v1/bmi', (string) $client->requests[0]->getUri());
    }

    public function testRequestFactoryIsInjectable(): void
    {
        $factory = new class () implements RequestFactoryInterface {
            public int $calls = 0;

            public function createRequest(string $method, $uri): RequestInterface
            {
                $this->calls++;

                return (new HttpFactory())->createRequest($method, $uri);
            }
        };

        (new NestApi(client: new FakeClient(new HttpResponse(200, [], self::OK)), requestFactory: $factory))->bmi();

        self::assertSame(1, $factory->calls);
    }

    public function testDefaultClientUsesThirtySecondTimeoutAndVerifiesSsl(): void
    {
        $client = (new ReflectionProperty(NestApi::class, 'client'))->getValue(new NestApi());
        self::assertInstanceOf(Client::class, $client);

        $config = (new ReflectionProperty(Client::class, 'config'))->getValue($client);
        self::assertEquals(30, $config['timeout']);
        self::assertTrue($config['verify']);
    }

    // Response

    public function testResponseProperties(): void
    {
        $response = $this->api()->bmi();

        self::assertSame(22.86, $response->data['bmi']);
        self::assertSame(['page' => 2], $response->meta);
        self::assertSame('NestAPI', $response->source['name']);
    }

    public function testResponsePropertiesAreReadOnly(): void
    {
        $response = $this->api()->bmi();

        $this->expectException(\Error::class);

        $response->data = 'x'; // @phpstan-ignore-line
    }

    public function testMetaIsOptional(): void
    {
        self::assertNull(Response::fromArray(['success' => true, 'data' => 1, 'source' => []])->meta);
    }

    public function testGetReadsDotPaths(): void
    {
        $response = $this->api()->bmi();

        self::assertSame(30, $response->get('input.age'));
        self::assertSame(22.86, $response->get('bmi'));
        self::assertSame(7, $response->get('items.0.id'));
        self::assertSame('d', $response->get('input.missing', 'd'));
        self::assertSame('d', $response->get('bmi.deeper', 'd'));
        self::assertNull($response->get('missing'));
    }

    public function testGetReturnsExistingNullRatherThanDefault(): void
    {
        self::assertNull($this->api()->bmi()->get('input.note', 'd'));
    }

    /** @return array<string, array{string}> */
    public static function nonArrayData(): array
    {
        return ['string' => ['"hello"'], 'null' => ['null'], 'number' => ['5']];
    }

    #[DataProvider('nonArrayData')]
    public function testNonArrayData(string $json): void
    {
        $response = $this->api('{"success":true,"data":' . $json . ',"source":{}}')->foo();

        self::assertSame(json_decode($json), $response->data);
        self::assertSame('d', $response->get('a', 'd'));
        self::assertNull($response['a']);
        self::assertFalse(isset($response['a']));
    }

    public function testListData(): void
    {
        $response = $this->api('{"success":true,"data":[{"id":1}],"source":{}}')->foo();

        self::assertSame(1, $response->get('0.id'));
        self::assertSame(['id' => 1], $response[0]);
    }

    public function testArrayAccessReads(): void
    {
        $response = $this->api()->bmi();

        self::assertSame(22.86, $response['bmi']);
        self::assertTrue(isset($response['bmi']));
        self::assertFalse(isset($response['missing']));
        self::assertNull($response['missing']);
    }

    public function testArrayAccessWriteThrows(): void
    {
        $response = $this->api()->bmi();

        $this->expectException(LogicException::class);

        $response['bmi'] = 1;
    }

    public function testArrayAccessUnsetThrows(): void
    {
        $response = $this->api()->bmi();

        $this->expectException(LogicException::class);

        unset($response['bmi']);
    }

    // Errors

    /** @return array<string, array{string, int, class-string<ApiException>}> */
    public static function errorCodes(): array
    {
        return [
            'not found' => ['NOT_FOUND', 404, ServiceOrResultNotFoundException::class],
            'bad request' => ['BAD_REQUEST', 400, BadRequestException::class],
            'unauthorized' => ['UNAUTHORIZED', 401, UnauthorizedException::class],
            'forbidden' => ['FORBIDDEN', 403, ForbiddenException::class],
            'param not found' => ['PARAM_NOT_FOUND', 400, ValidationException::class],
            'invalid param value' => ['INVALID_PARAM_VALUE', 400, ValidationException::class],
            'internal error' => ['INTERNAL_ERROR', 500, ServerException::class],
            'upstream unavailable' => ['UPSTREAM_UNAVAILABLE', 503, UpstreamUnavailableException::class],
            'empty answer' => ['EMPTY_ANSWER', 503, EmptyAnswerException::class],
        ];
    }

    /** @param class-string<ApiException> $class */
    #[DataProvider('errorCodes')]
    public function testErrorMapping(string $code, int $status, string $class): void
    {
        $body = json_encode(['success' => false, 'error' => ['code' => $code, 'message' => 'm', 'details' => ['x']]]);

        try {
            $this->api($body, $status)->foo();
            self::fail('Expected an exception');
        } catch (ApiException $e) {
            self::assertSame($class, $e::class);
            self::assertSame($code, $e->errorCode);
            self::assertSame($status, $e->status);
            self::assertSame(['x'], $e->details);
            self::assertSame('m', $e->getMessage());
        }
    }

    public function testErrorDependsOnCodeNotMessage(): void
    {
        $this->expectException(ValidationException::class);

        $this->api('{"success":false,"error":{"code":"PARAM_NOT_FOUND","message":"Route not found"}}', 400)->foo();
    }

    public function testDetailsShapes(): void
    {
        $details = [
            'parameter' => 'age',
            'description' => 'The age parameter has an invalid value',
            'allowedValues' => '1-120',
        ];
        $body = json_encode([
            'success' => false,
            'error' => [
                'code' => 'INVALID_PARAM_VALUE',
                'message' => 'Invalid parameter value',
                'details' => $details,
            ],
        ]);

        try {
            $this->api($body, 400)->bmi();
            self::fail('Expected an exception');
        } catch (ValidationException $e) {
            self::assertSame($details, $e->details);
        }
    }

    public function testDetailsAreOptional(): void
    {
        try {
            $this->api('{"success":false,"error":{"code":"NOT_FOUND","message":"m"}}', 404)->foo();
            self::fail('Expected an exception');
        } catch (ServiceOrResultNotFoundException $e) {
            self::assertNull($e->details);
        }
    }

    /** @return array<string, array{string, int, class-string<ApiException>}> */
    public static function failuresWithoutCode(): array
    {
        return [
            'no error' => ['{"success":false}', 400, ApiException::class],
            'error not an object' => ['{"success":false,"error":"boom"}', 400, ApiException::class],
            'no error on 5xx' => ['{"success":false}', 500, ServerException::class],
        ];
    }

    /** @param class-string<ApiException> $class */
    #[DataProvider('failuresWithoutCode')]
    public function testFailureWithoutErrorCode(string $body, int $status, string $class): void
    {
        try {
            $this->api($body, $status)->foo();
            self::fail('Expected an exception');
        } catch (ApiException $e) {
            self::assertSame($class, $e::class);
            self::assertSame('', $e->errorCode);
            self::assertSame($status, $e->status);
        }
    }

    // Transport

    /** @return array<string, array{string, int}> */
    public static function malformedBodies(): array
    {
        return [
            'html' => ['<html>502 Bad Gateway</html>', 502],
            'empty' => ['', 200],
            'truncated' => ['{"success":tr', 200],
            'no success field' => ['{"data":1}', 200],
            'empty object' => ['{}', 200],
            'json list' => ['[1,2]', 200],
            'json string' => ['"ok"', 200],
            'json null' => ['null', 200],
            'null success' => ['{"success":null}', 200],
            'non-boolean success' => ['{"success":"true","data":1}', 200],
        ];
    }

    #[DataProvider('malformedBodies')]
    public function testMalformedBodyThrowsTransportException(string $body, int $status): void
    {
        $this->expectException(TransportException::class);

        $this->api($body, $status)->foo();
    }

    public function testNetworkFailureThrowsTransportException(): void
    {
        $failure = new ConnectException('Connection refused', new Request('GET', 'https://x.test'));
        $api = new NestApi(client: new FakeClient($failure));

        try {
            $api->bmi();
            self::fail('Expected an exception');
        } catch (TransportException $e) {
            self::assertSame($failure, $e->getPrevious());
        }
    }

    public function testTransportExceptionIsNotApiException(): void
    {
        self::assertFalse(is_a(TransportException::class, ApiException::class, true));
    }
}
