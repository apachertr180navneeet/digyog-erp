<?php

namespace App\Http\Controllers;

use App\Support\Notify;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    public function index(Request $request)
    {
        $me = Auth::user();
        $myId = (int) $me->id;

        $contacts = DB::table('users')
            ->leftJoin('roles', 'users.role_id', '=', 'roles.id')
            ->leftJoin('employees', 'users.id', '=', 'employees.user_id')
            ->leftJoin('freelancers', 'users.id', '=', 'freelancers.user_id')
            ->where('users.id', '!=', $myId)
            ->where('users.is_active', true)
            ->select(
                'users.id',
                'users.name',
                'users.email',
                'users.last_login_at',
                'roles.name as role_name',
                'roles.slug as role_slug',
                DB::raw('COALESCE(employees.employee_code, freelancers.freelancer_code) as member_code'),
                DB::raw('COALESCE(employees.avatar_color, freelancers.avatar_color, "#2563EB") as avatar_color')
            )
            ->orderBy('users.name')
            ->get();

        // Attach unread count & last message per contact
        $unreadBySender = DB::table('chat_messages')
            ->where('receiver_id', $myId)
            ->where('is_read', false)
            ->select('sender_id', DB::raw('COUNT(*) as cnt'))
            ->groupBy('sender_id')
            ->pluck('cnt', 'sender_id');

        $lastMessages = DB::table('chat_messages')
            ->where(function ($q) use ($myId) {
                $q->where('sender_id', $myId)->orWhere('receiver_id', $myId);
            })
            ->orderByDesc('id')
            ->get()
            ->unique(fn ($m) => (int) $m->sender_id === $myId ? (int) $m->receiver_id : (int) $m->sender_id)
            ->keyBy(fn ($m) => (int) $m->sender_id === $myId ? (int) $m->receiver_id : (int) $m->sender_id);

        $contacts = $contacts->map(function ($c) use ($unreadBySender, $lastMessages) {
            $lm = $lastMessages->get($c->id);
            $c->unread_count = (int) ($unreadBySender->get($c->id) ?? 0);
            $c->last_message = $lm ? Str::limit($lm->message, 38) : null;
            $c->last_message_at = $lm ? $lm->created_at : null;
            $c->last_message_id = $lm ? $lm->id : 0;
            return $c;
        })->sortByDesc('last_message_id')->values();

        $activePeerId = (int) $request->query('user_id', $contacts->first()->id ?? 0);
        $activePeer = $contacts->firstWhere('id', $activePeerId) ?? $contacts->first();

        $messages = collect();
        if ($activePeer) {
            DB::table('chat_messages')
                ->where('sender_id', $activePeer->id)
                ->where('receiver_id', $myId)
                ->where('is_read', false)
                ->update(['is_read' => true, 'read_at' => now(), 'updated_at' => now()]);

            $activePeer->unread_count = 0;
            $messages = $this->fetchConversation($myId, (int) $activePeer->id);
        }

        return view('chat.index', compact('contacts', 'activePeer', 'messages'));
    }

    public function messages(int $peerId)
    {
        $myId = (int) Auth::id();
        $peer = DB::table('users')->where('id', $peerId)->first(['id', 'name']);
        abort_unless($peer, 404);

        DB::table('chat_messages')
            ->where('sender_id', $peerId)
            ->where('receiver_id', $myId)
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now(), 'updated_at' => now()]);

        return response()->json([
            'ok' => true,
            'messages' => $this->fetchConversation($myId, $peerId),
        ]);
    }

    public function send(Request $request, int $peerId)
    {
        $myId = (int) Auth::id();
        $peer = DB::table('users')->where('id', $peerId)->where('is_active', true)->first();
        abort_unless($peer, 404);

        $data = $request->validate([
            'message' => 'required|string|max:4000',
            'attachment_url' => 'nullable|url|max:500',
        ]);

        $now = now();
        $id = DB::table('chat_messages')->insertGetId([
            'sender_id' => $myId,
            'receiver_id' => $peerId,
            'message' => trim($data['message']),
            'attachment_url' => !empty($data['attachment_url']) ? trim($data['attachment_url']) : null,
            'is_read' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $senderName = Auth::user()->name ?? 'User';
        Notify::user(
            $peerId,
            'Chat Message',
            "New message from {$senderName}",
            Str::limit(trim($data['message']), 90),
            route('chat.index', ['user_id' => $myId])
        );

        $ist = Carbon::parse($now)->setTimezone('Asia/Kolkata');

        return response()->json([
            'ok' => true,
            'message' => [
                'id' => $id,
                'sender_id' => $myId,
                'is_mine' => true,
                'message' => trim($data['message']),
                'attachment_url' => !empty($data['attachment_url']) ? trim($data['attachment_url']) : null,
                'is_read' => false,
                'time_12h' => $ist->format('h:i A'),
                'date_label' => 'Today',
            ],
        ]);
    }

    public function unreadSummary()
    {
        $myId = (int) Auth::id();
        $byUser = DB::table('chat_messages')
            ->where('receiver_id', $myId)
            ->where('is_read', false)
            ->select('sender_id', DB::raw('COUNT(*) as cnt'))
            ->groupBy('sender_id')
            ->pluck('cnt', 'sender_id');

        return response()->json([
            'total_unread' => (int) $byUser->sum(),
            'by_user' => $byUser,
        ]);
    }

    private function fetchConversation(int $myId, int $peerId)
    {
        $today = Carbon::today('Asia/Kolkata')->toDateString();
        $yesterday = Carbon::yesterday('Asia/Kolkata')->toDateString();

        return DB::table('chat_messages')
            ->where(function ($q) use ($myId, $peerId) {
                $q->where('sender_id', $myId)->where('receiver_id', $peerId);
            })
            ->orWhere(function ($q) use ($myId, $peerId) {
                $q->where('sender_id', $peerId)->where('receiver_id', $myId);
            })
            ->orderBy('id')
            ->limit(200)
            ->get()
            ->map(function ($m) use ($myId, $today, $yesterday) {
                $ist = Carbon::parse($m->created_at)->setTimezone('Asia/Kolkata');
                $d = $ist->toDateString();
                $dateLabel = $d === $today ? 'Today' : ($d === $yesterday ? 'Yesterday' : $ist->format('d-m-Y'));

                return [
                    'id' => $m->id,
                    'sender_id' => (int) $m->sender_id,
                    'is_mine' => (int) $m->sender_id === $myId,
                    'message' => $m->message,
                    'attachment_url' => $m->attachment_url,
                    'is_read' => (bool) $m->is_read,
                    'time_12h' => $ist->format('h:i A'),
                    'date_label' => $dateLabel,
                ];
            });
    }
}
