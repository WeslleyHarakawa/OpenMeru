<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use ZBateson\MailMimeParser\Header\DateHeader;
use ZBateson\MailMimeParser\MailMimeParser;

return new class extends Migration
{
    /**
     * Received mail was stored with the hour of the sender's clock, read as UTC. Each
     * original .eml says the real time zone; only rows still holding that hour change.
     */
    public function up(): void
    {
        $disk = Storage::disk('local');
        $parser = new MailMimeParser;

        DB::table('messages')->whereNotNull('raw_path')->select(['id', 'raw_path', 'date'])->chunkById(200, function ($rows) use ($disk, $parser) {
            foreach ($rows as $row) {
                if (! $disk->exists($row->raw_path) || ! ($stream = $disk->readStream($row->raw_path))) {
                    continue;
                }
                // The headers are enough: the body and its files stay on disk.
                $head = '';
                while (($line = fgets($stream)) !== false && trim($line) !== '' && strlen($head) < 262144) {
                    $head .= $line;
                }
                fclose($stream);
                $header = $parser->parse($head."\r\n", false)->getHeader('Date');
                $sent = $header instanceof DateHeader ? $header->getDateTime() : null;
                if ($sent && $sent->getOffset() !== 0 && substr((string) $row->date, 0, 19) === $sent->format('Y-m-d H:i:s')) {
                    DB::table('messages')->where('id', $row->id)->update(['date' => Carbon::instance($sent)->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s')]);
                }
            }
        });
    }
};
