<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Article;
use Illuminate\Support\Facades\Cache;

class SyncArticleViews extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'articles:sync-views';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync article view counts from Redis to the database';

    /**
     * Execute the console command.
     */

    public function handle()
    {
        $redis = Cache::store('redis')->getRedis();
        $redis->select(config('database.redis.cache.database'));
        $keys = $redis->keys('laravel-cache-article:*:views');

        $this->info('Syncing Article views...');

        foreach ($keys as $key) {
            // Match the full key with laravel-cache- prefix
            if (preg_match('/laravel-cache-article:(\d+):views/', $key, $matches)) {
                $articleId = $matches[1];
                $views = $redis->get($key);

                if ($views !== null) {
                    Article::where('id', $articleId)->update(['views' => $views]);
                    $this->info("Synced article ID {$articleId} with {$views} views.");
                }
            }
        }

        $this->info('All article views have been synced successfully!');
    }


}
