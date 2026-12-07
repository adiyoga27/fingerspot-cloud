<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tran;
use App\Models\Webhooks;
use Illuminate\Http\Request;

class LogController extends Controller
{
    public function webhooks(Request $request)
    {
        $q = Webhooks::query()->orderByDesc('id');
        if ($request->filled('type_hit')) {
            $q->where('type_hit', $request->type_hit);
        }
        if ($request->filled('cloud_id')) {
            $q->where('cloud_id', $request->cloud_id);
        }
        if ($request->filled('q')) {
            $q->where('data', 'like', '%'.$request->q.'%');
        }
        $webhooks = $q->paginate(30)->withQueryString();
        $types = Webhooks::select('type_hit')->distinct()->pluck('type_hit');

        return view('admin.webhooks.index', compact('webhooks', 'types'));
    }

    public function webhook(Webhooks $webhook)
    {
        $pretty = self::pretty($webhook->data);

        return view('admin.webhooks.show', compact('webhook', 'pretty'));
    }

    public function commands(Request $request)
    {
        $q = Tran::query()->orderByDesc('id');
        if ($request->filled('q')) {
            $q->where(fn ($w) => $w->where('title', 'like', '%'.$request->q.'%')->orWhere('hits', 'like', '%'.$request->q.'%'));
        }
        $trans = $q->paginate(30)->withQueryString();

        return view('admin.commands.index', compact('trans'));
    }

    public function command(Tran $tran)
    {
        $hits = json_decode($tran->hits, true);
        if (is_string($hits)) {
            $hits = json_decode($hits, true) ?? $hits;
        }
        $transId = is_array($hits) ? ($hits['trans_id'] ?? null) : null;

        // Async replies from the device arrive via webhook with the same trans_id
        $replies = $transId
            ? Webhooks::where('type_hit', '!=', 'attlog')
                ->where('data', 'REGEXP', '"trans_id":"?'.preg_quote((string) $transId).'"?[,}]')->orderBy('id')->get()
            : collect();

        return view('admin.commands.show', [
            'tran' => $tran,
            'hits' => self::pretty($tran->hits),
            'results' => self::pretty($tran->results),
            'replies' => $replies,
        ]);
    }

    public static function pretty($raw): string
    {
        $data = is_string($raw) ? json_decode($raw, true) : $raw;
        if (is_string($data)) {
            $data = json_decode($data, true) ?? $data;
        }
        if ($data === null) {
            return (string) $raw;
        }
        // Fingerprint templates are huge and unreadable; trim them.
        array_walk_recursive($data, function (&$v, $k) {
            if ($k === 'template' && is_string($v) && strlen($v) > 80) {
                $v = substr($v, 0, 80).'… ('.strlen($v).' karakter)';
            }
        });

        return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
