<?php

namespace App\Shared\Integrations;

use PHPUnit\Framework\Assert;

/**
 * Shared by every FakeDriver: records each call in memory and can be told
 * to fail or to be slow, for resilience tests (docs/integrasi.md).
 *
 * A fake calls record() first in every interface method. record() stores
 * the call, waits the configured delay, then throws a queued failure.
 */
trait FakeBehaviour
{
    /** @var list<RecordedCall> */
    private array $recordedCalls = [];

    /** @var array<string, list<IntegrationException>> */
    private array $queuedFailures = [];

    private ?IntegrationException $permanentFailure = null;

    private int $delayMilliseconds = 0;

    /**
     * @return list<RecordedCall>
     */
    public function calls(?string $method = null): array
    {
        return array_values(array_filter(
            $this->recordedCalls,
            fn (RecordedCall $call): bool => $method === null || $call->method === $method,
        ));
    }

    /**
     * The next call to $method throws $exception (a TimeoutException by default).
     */
    public function failNext(string $method, ?IntegrationException $exception = null): static
    {
        $this->queuedFailures[$method][] = $exception ?? new TimeoutException("Fake: {$method} dipaksa timeout.");

        return $this;
    }

    /**
     * Every call throws $exception (a ConnectionFailedException by default) until recover().
     */
    public function failAlways(?IntegrationException $exception = null): static
    {
        $this->permanentFailure = $exception ?? new ConnectionFailedException('Fake: layanan dipaksa tidak bisa dihubungi.');

        return $this;
    }

    public function recover(): static
    {
        $this->permanentFailure = null;
        $this->queuedFailures = [];

        return $this;
    }

    /**
     * Every call waits this long before answering (a real sleep).
     */
    public function slowDown(int $milliseconds): static
    {
        $this->delayMilliseconds = max(0, $milliseconds);

        return $this;
    }

    public function resetCalls(): static
    {
        $this->recordedCalls = [];

        return $this;
    }

    /**
     * @param  (callable(RecordedCall): bool)|null  $matching
     */
    public function assertCalled(string $method, ?callable $matching = null, ?int $times = null): void
    {
        $calls = array_filter($this->calls($method), fn (RecordedCall $call): bool => $matching === null || $matching($call));

        if ($times === null) {
            Assert::assertNotEmpty($calls, "Fake: {$method} tidak pernah dipanggil dengan argumen yang diharapkan.");

            return;
        }

        Assert::assertCount($times, $calls, "Fake: {$method} dipanggil ".count($calls)." kali, diharapkan {$times}.");
    }

    public function assertNotCalled(string $method): void
    {
        Assert::assertEmpty($this->calls($method), "Fake: {$method} dipanggil, padahal tidak diharapkan.");
    }

    /**
     * @param  list<mixed>  $arguments
     *
     * @throws IntegrationException
     */
    protected function record(string $method, array $arguments): void
    {
        $this->recordedCalls[] = new RecordedCall($method, $arguments, (float) now()->format('U.u'));

        if ($this->delayMilliseconds > 0) {
            usleep($this->delayMilliseconds * 1000);
        }

        if ($this->permanentFailure !== null) {
            throw $this->permanentFailure;
        }

        if (($this->queuedFailures[$method] ?? []) !== []) {
            throw array_shift($this->queuedFailures[$method]);
        }
    }
}
