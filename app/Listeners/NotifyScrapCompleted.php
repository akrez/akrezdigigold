<?php

namespace App\Listeners;

use App\Enums\CaratEnum;
use App\Enums\SourceEnum;
use App\Events\ScrapCompletedEvent;
use App\Services\BaleService;
use App\Services\ScrapAnalyzeService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class NotifyScrapCompleted implements ShouldQueue
{
    public function __construct(
        protected ScrapAnalyzeService $scrapService,
        protected BaleService $bale,
    ) {}

    public function handle(ScrapCompletedEvent $event): void
    {
        return; // Temporarily disabled

        $summary = $this->scrapService->getCheapestVariantsCache();
        $scrapSummary = $this->extractScrapSummary(
            $summary,
            $event->scrap->source,
            $event->scrap->category,
        );
        if (! $scrapSummary) {
            return;
        }
        $variant = $scrapSummary['variants'][0] ?? null;
        if (! $variant) {
            return;
        }
        $source = SourceEnum::fromString($scrapSummary['source']);
        if (! $source) {
            return;
        }
        $hashtag = '#SCRAP_'.$source->name;
        $this->deleteMessages($hashtag);
        $caption = [
            '*'.$variant['ttl'].'*',
            implode(' ', [
                'بهترین قیمت سکه و شمش طلای',
                '*'.$source->trans().'*',
                'تا ساعت',
                verta()->format('H:i'),
                'تاریخ',
                verta()->format('d %B Y'),
            ]),
            '*عیار*'.' '.CaratEnum::CARAT_18->trans(),
            '*وزن*'.' '.$variant['siz'].' '.'گرم',
            '*قیمت*'.' '.$variant['prcf'],
            '*قیمت هر گرم*'.' '.$variant['ppgf'],
            '',
            $variant['url'],
            '',
            $hashtag,
            '',
            $this->bale->getChannelId(),
        ];

        $this->bale->sendPhoto($variant['img'], implode("\n", $caption), [
            'parse_mode' => 'Markdown',
        ]);
    }

    protected function deleteMessages(string $filter)
    {
        $updates = $this->bale->getUpdates(24)->json('result');
        foreach ($updates as $update) {
            if (
                Str::contains(Arr::get($update, 'message.text'), $filter) ||
                Str::contains(Arr::get($update, 'message.caption'), $filter)
            ) {
                $messageId = Arr::get($update, 'message.message_id');
                $chatId = Arr::get($update, 'message.chat.id');
                if ($chatId && $messageId) {
                    $this->bale->deleteMessage($chatId, $messageId);
                }
            }
        }
    }

    /**
     * @param  array<int, array{
     *     source: string,
     *     category: string,
     *     carat: string,
     *     variants: array<int, array<string, mixed>>
     * }>  $summary
     * @return array{
     *     source: string,
     *     category: string,
     *     carat: string,
     *     variants: array<int, array<string, mixed>>
     * }|null
     */
    protected function extractScrapSummary(array $summary, string $source, string $category): ?array
    {
        foreach ($summary as $scrapSummary) {
            if (
                $scrapSummary['source'] === $source
                && $scrapSummary['category'] === $category
                && $scrapSummary['carat'] === CaratEnum::CARAT_18->name
            ) {
                return $scrapSummary;
            }
        }

        return null;
    }
}
