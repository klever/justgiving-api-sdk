<?php

namespace Konsulting\JustGivingApiSdk\Tests\Client;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Konsulting\JustGivingApiSdk\JustGivingClient;
use Konsulting\JustGivingApiSdk\Support\Auth\AppAuth;
use Konsulting\JustGivingApiSdk\Tests\TestCase;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;

class ImagesClientTest extends TestCase
{
    #[Test]
    public function it_uploads_an_image_without_a_page_and_returns_the_hosted_url()
    {
        $filename = __DIR__.'/../img/jpg.jpg';
        $hostedUrl = 'https://images.justgiving.com/image/abc.jpg';

        $http = Mockery::mock(ClientInterface::class);
        $http->shouldReceive('sendRequest')
            ->withArgs(fn (RequestInterface $request) => $request->getMethod() === 'POST'
                && (string) $request->getUri() === 'https://api.justgiving.com/v1/images/upload'
                && $request->getHeaderLine('Content-Type') === 'image/jpeg'
                && (string) $request->getBody() === file_get_contents($filename))
            ->once()
            ->andReturn(new Response(200, [], json_encode(['url' => $hostedUrl])));

        $client = new JustGivingClient(new AppAuth('abcdef'), $http);

        $response = $client->images->upload($filename, 'image/jpeg');

        $this->assertSame($hostedUrl, $response->body->url);
    }

    #[Test]
    public function it_applies_the_timeout_to_the_upload_only()
    {
        $handler = new MockHandler([new Response(200, [], '{}'), new Response(200, [], '{}')]);
        $client = new JustGivingClient(new AppAuth('abcdef'), new Client(['handler' => $handler]));

        $client->images->upload(__DIR__.'/../img/jpg.jpg', 'image/jpeg', 30);
        $this->assertSame(30, $handler->getLastOptions()['timeout']);

        $client->countries->countries();
        $this->assertArrayNotHasKey('timeout', $handler->getLastOptions());
    }

    #[Test]
    public function it_returns_error_responses_when_a_timeout_is_set()
    {
        $handler = new MockHandler([new Response(400, [], json_encode(['errorMessage' => 'Invalid image']))]);
        $client = new JustGivingClient(new AppAuth('abcdef'), new Client(['handler' => HandlerStack::create($handler)]));

        $response = $client->images->upload(__DIR__.'/../img/jpg.jpg', 'image/jpeg', 30);

        $this->assertFalse($response->wasSuccessful());
        $this->assertSame('Invalid image', $response->errors['General']);
    }
}
