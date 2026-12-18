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
            $c->last_message_id = $lm ? $lm->id : 0;
            return $c;
        })->sortByDesc('last_message_id')->values();

        // Groups where current user is a member
        $groups = DB::table('chat_groups')
            ->join('chat_group_members', 'chat_groups.id', '=', 'chat_group_members.group_id')
            ->where('chat_group_members.user_id', $myId)
            ->select('chat_groups.*', 'chat_group_members.last_read_message_id')
            ->orderByDesc('chat_groups.id')
            ->get()
            ->map(function ($g) use ($myId) {
                $g->members_count = DB::table('chat_group_members')->where('group_id', $g->id)->count();
                $g->member_names = DB::table('chat_group_members')
                    ->join('users', 'chat_group_members.user_id', '=', 'users.id')
                    ->where('chat_group_members.group_id', $g->id)
                    ->pluck('users.name')
                    ->implode(', ');
                $lastMsg = DB::table('chat_group_messages')->where('group_id', $g->id)->orderByDesc('id')->first();
                $g->last_message = $lastMsg ? Str::limit($lastMsg->message, 38) : null;
                $g->last_message_id = $lastMsg ? $lastMsg->id : 0;
                $g->unread_count = DB::table('chat_group_messages')
                    ->where('group_id', $g->id)
                    ->where('sender_id', '!=', $myId)
                    ->where('id', '>', (int) $g->last_read_message_id)
                    ->count();
                return $g;
            });

        $activeGroup = null;
        $activePeer = null;
        $messages = collect();

        if ($request->filled('group_id')) {
            $activeGroup = $groups->firstWhere('id', (int) $request->query('group_id'));
            if ($activeGroup) {
                $maxId = (int) (DB::table('chat_group_messages')->where('group_id', $activeGroup->id)->max('id') ?? 0);
                DB::table('chat_group_members')
                    ->where('group_id', $activeGroup->id)
                    ->where('user_id', $myId)
                    ->update(['last_read_message_id' => $maxId, 'updated_at' => now()]);
                $activeGroup->unread_count = 0;
                $messages = $this->fetchGroupConversation($myId, (int) $activeGroup->id);
            }
        } elseif ($request->filled('user_id')) {
            $activePeer = $contacts->firstWhere('id', (int) $request->query('user_id'));
        } elseif ($contacts->isNotEmpty()) {
            $activePeer = $contacts->first();
        } elseif ($groups->isNotEmpty()) {
            $activeGroup = $groups->first();
        }

        if ($activePeer) {
            DB::table('chat_messages')
                ->where('sender_id', $activePeer->id)
                ->where('receiver_id', $myId)
                ->where('is_read', false)
                ->update(['is_read' => true, 'read_at' => now(), 'updated_at' => now()]);

            $activePeer->unread_count = 0;
            $messages = $this->fetchConversation($myId, (int) $activePeer->id);
        }

        return view('chat.index', compact('contacts', 'groups', 'activePeer', 'activeGroup', 'messages'));
    }

    public function createGroup(Request $request)
    {
        $myId = (int) Auth::id();
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'member_ids' => 'required|array|min:1',
            'member_ids.*' => 'integer|exists:users,id',
        ]);

        $colors = ['#2563EB', '#4F46E5', '#0891B2', '#16A34A', '#D97706', '#DB2777'];
        $groupId = DB::transaction(function () use ($data, $myId, $colors) {
            $gid = DB::table('chat_groups')->insertGetId([
                'name' => trim($data['name']),
                'created_by' => $myId,
                'avatar_color' => $colors[array_rand($colors)],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $memberIds = collect($data['member_ids'])->map(fn ($id) => (int) $id)->push($myId)->unique()->values();
            foreach ($memberIds as $uid) {
                DB::table('chat_group_members')->insert([
                    'group_id' => $gid,
                    'user_id' => $uid,
                    'last_read_message_id' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $gid;
        });

        $creatorName = Auth::user()->name ?? 'User';
        foreach (collect($data['member_ids'])->unique() as $uid) {
            if ((int) $uid !== $myId) {
                Notify::user(
                    (int) $uid,
                    'Chat Group',
                    "Added to Group: {$data['name']}",
                    "{$creatorName} created a group and added you.",
                    route('chat.index', ['group_id' => $groupId])
                );
            }
        }

        return redirect()->route('chat.index', ['group_id' => $groupId])->with('success', 'Chat group created!');
    }

    public function groupDetails(int $groupId)
    {
        $myId = (int) Auth::id();
        $isAdmin = (bool) Auth::user()?->hasRole('admin');
        $isMember = DB::table('chat_group_members')
            ->where('group_id', $groupId)
            ->where('user_id', $myId)
            ->exists();
        abort_unless($isAdmin || $isMember, 403);

        $group = DB::table('chat_groups')->where('id', $groupId)->firstOrFail(['id', 'name']);
        $memberIds = DB::table('chat_group_members')
            ->where('group_id', $groupId)
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->values();

        return response()->json([
            'id' => (int) $group->id,
            'name' => $group->name,
            'member_ids' => $memberIds,
            'is_admin' => $isAdmin,
        ]);
    }

    public function updateGroup(Request $request, int $groupId)
    {
        $myId = (int) Auth::id();
        $isAdmin = (bool) Auth::user()?->hasRole('admin');
        $isMember = DB::table('chat_group_members')
            ->where('group_id', $groupId)
            ->where('user_id', $myId)
            ->exists();
        abort_unless($isAdmin || $isMember, 403);

        $group = DB::table('chat_groups')->where('id', $groupId)->firstOrFail();

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'member_ids' => 'required|array|min:1',
            'member_ids.*' => 'integer|exists:users,id',
        ]);

        $newName = trim($data['name']);
        $newMemberIds = collect($data['member_ids'])->map(fn ($id) => (int) $id)->unique()->values();
        $oldMemberIds = DB::table('chat_group_members')
            ->where('group_id', $groupId)
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id);

        DB::transaction(function () use ($groupId, $newName, $newMemberIds, $oldMemberIds) {
            DB::table('chat_groups')->where('id', $groupId)->update([
                'name' => $newName,
                'updated_at' => now(),
            ]);

            $toRemove = $oldMemberIds->diff($newMemberIds)->values();
            if ($toRemove->isNotEmpty()) {
                DB::table('chat_group_members')
                    ->where('group_id', $groupId)
                    ->whereIn('user_id', $toRemove)
                    ->delete();
            }

            $toAdd = $newMemberIds->diff($oldMemberIds)->values();
            foreach ($toAdd as $uid) {
                DB::table('chat_group_members')->insert([
                    'group_id' => $groupId,
                    'user_id' => $uid,
                    'last_read_message_id' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        $actorName = Auth::user()->name ?? 'User';
        foreach ($newMemberIds->diff($oldMemberIds) as $uid) {
            if ($uid !== $myId) {
                Notify::user(
                    $uid,
                    'Chat Group',
                    "Added to Group: {$newName}",
                    "{$actorName} added you to the group.",
                    route('chat.index', ['group_id' => $groupId])
                );
            }
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'id' => $groupId, 'name' => $newName]);
        }

        return back()->with('success', 'Chat group updated!');
    }

    public function deleteGroup(Request $request, int $groupId)
    {
        abort_unless(Auth::user()?->hasRole('admin'), 403, 'Only Admin can delete chat groups.');

        DB::table('chat_groups')->where('id', $groupId)->firstOrFail();

        DB::transaction(function () use ($groupId) {
            DB::table('chat_group_messages')->where('group_id', $groupId)->delete();
            DB::table('chat_group_members')->where('group_id', $groupId)->delete();
            DB::table('chat_groups')->where('id', $groupId)->delete();
        });

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()->route('chat.monitor')->with('success', 'Chat group deleted!');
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

    public function groupMessages(int $groupId)
    {
        $myId = (int) Auth::id();
        $isMember = DB::table('chat_group_members')
            ->where('group_id', $groupId)
            ->where('user_id', $myId)
            ->exists();
        abort_unless($isMember, 403);

        $maxId = (int) (DB::table('chat_group_messages')->where('group_id', $groupId)->max('id') ?? 0);
        DB::table('chat_group_members')
            ->where('group_id', $groupId)
            ->where('user_id', $myId)
            ->update(['last_read_message_id' => $maxId, 'updated_at' => now()]);

        return response()->json([
            'ok' => true,
            'messages' => $this->fetchGroupConversation($myId, $groupId),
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

        if ($peerId !== $myId) {
            $senderName = Auth::user()->name ?? 'User';
            Notify::user(
                $peerId,
                'Chat Message',
                "New message from {$senderName}",
                Str::limit(trim($data['message']), 90),
                route('chat.index', ['user_id' => $myId])
            );
        }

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

    public function sendGroupMessage(Request $request, int $groupId)
    {
        $myId = (int) Auth::id();
        $isMember = DB::table('chat_group_members')
            ->where('group_id', $groupId)
            ->where('user_id', $myId)
            ->exists();
        abort_unless($isMember, 403);

        $group = DB::table('chat_groups')->where('id', $groupId)->firstOrFail();

        $data = $request->validate([
            'message' => 'required|string|max:4000',
            'attachment_url' => 'nullable|url|max:500',
        ]);

        $now = now();
        $id = DB::table('chat_group_messages')->insertGetId([
            'group_id' => $groupId,
            'sender_id' => $myId,
            'message' => trim($data['message']),
            'attachment_url' => !empty($data['attachment_url']) ? trim($data['attachment_url']) : null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('chat_group_members')
            ->where('group_id', $groupId)
            ->where('user_id', $myId)
            ->update(['last_read_message_id' => $id, 'updated_at' => now()]);

        $senderName = Auth::user()->name ?? 'User';
        $otherMemberIds = DB::table('chat_group_members')
            ->where('group_id', $groupId)
            ->where('user_id', '!=', $myId)
            ->pluck('user_id');

        foreach ($otherMemberIds as $uid) {
            Notify::user(
                (int) $uid,
                'Group Chat',
                "{$group->name}: {$senderName}",
                Str::limit(trim($data['message']), 90),
                route('chat.index', ['group_id' => $groupId])
            );
        }

        return response()->json(['ok' => true, 'id' => $id]);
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

        $groupUnread = (int) DB::table('chat_group_messages')
            ->join('chat_group_members', 'chat_group_messages.group_id', '=', 'chat_group_members.group_id')
            ->where('chat_group_members.user_id', $myId)
            ->where('chat_group_messages.sender_id', '!=', $myId)
            ->whereColumn('chat_group_messages.id', '>', 'chat_group_members.last_read_message_id')
            ->count();

        return response()->json([
            'total_unread' => (int) $byUser->sum() + $groupUnread,
            'by_user' => $byUser,
            'group_unread' => $groupUnread,
        ]);
    }

    public function widgetData()
    {
        $myId = (int) Auth::id();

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

        $contacts = DB::table('users')
            ->leftJoin('roles', 'users.role_id', '=', 'roles.id')
            ->leftJoin('employees', 'users.id', '=', 'employees.user_id')
            ->leftJoin('freelancers', 'users.id', '=', 'freelancers.user_id')
            ->where('users.id', '!=', $myId)
            ->where('users.is_active', true)
            ->select(
                'users.id',
                'users.name',
                'roles.name as role_name',
                'roles.slug as role_slug',
                DB::raw('COALESCE(employees.avatar_color, freelancers.avatar_color, "#2563EB") as avatar_color')
            )
            ->orderBy('users.name')
            ->get()
            ->map(function ($c) use ($unreadBySender, $lastMessages) {
                $lm = $lastMessages->get($c->id);
                $c->unread_count = (int) ($unreadBySender->get($c->id) ?? 0);
                $c->last_message = $lm ? Str::limit($lm->message, 36) : null;
                $c->last_message_id = $lm ? (int) $lm->id : 0;
                $c->last_ts = $lm ? strtotime($lm->created_at) : 0;
                $c->last_time = $lm ? Carbon::parse($lm->created_at)->setTimezone('Asia/Kolkata')->format('h:i A') : null;
                $c->has_history = (bool) $lm;
                return $c;
            })
            ->sortByDesc('last_message_id')
            ->values();

        $groups = DB::table('chat_groups')
            ->join('chat_group_members', 'chat_groups.id', '=', 'chat_group_members.group_id')
            ->where('chat_group_members.user_id', $myId)
            ->select('chat_groups.id', 'chat_groups.name', 'chat_groups.avatar_color', 'chat_groups.created_at', 'chat_group_members.last_read_message_id')
            ->orderByDesc('chat_groups.id')
            ->get()
            ->map(function ($g) use ($myId) {
                $lm = DB::table('chat_group_messages')->where('group_id', $g->id)->orderByDesc('id')->first();
                $g->last_message = $lm ? Str::limit($lm->message, 36) : null;
                $g->last_message_id = $lm ? (int) $lm->id : 0;
                $g->last_ts = $lm ? strtotime($lm->created_at) : strtotime($g->created_at ?? 'now');
                $g->last_time = $lm ? Carbon::parse($lm->created_at)->setTimezone('Asia/Kolkata')->format('h:i A') : null;
                $g->has_history = true;
                $g->unread_count = DB::table('chat_group_messages')
                    ->where('group_id', $g->id)
                    ->where('sender_id', '!=', $myId)
                    ->where('id', '>', (int) $g->last_read_message_id)
                    ->count();
                return $g;
            });

        return response()->json([
            'contacts' => $contacts,
            'groups' => $groups,
        ]);
    }

    public function adminMonitor(Request $request)
    {
        abort_unless(Auth::user()?->hasRole('admin'), 403, 'Only Admin can view all conversations.');

        $usersMap = DB::table('users')
            ->leftJoin('roles', 'users.role_id', '=', 'roles.id')
            ->select('users.id', 'users.name', 'users.email', 'roles.name as role_name')
            ->get()
            ->keyBy('id');

        $rawDirect = DB::table('chat_messages')->orderByDesc('id')->get();
        $directPairs = [];
        foreach ($rawDirect as $m) {
            $u1 = min((int) $m->sender_id, (int) $m->receiver_id);
            $u2 = max((int) $m->sender_id, (int) $m->receiver_id);
            $key = $u1 . '-' . $u2;
            if (!isset($directPairs[$key])) {
                $userA = $usersMap->get($u1);
                $userB = $usersMap->get($u2);
                if (!$userA || !$userB) continue;
                $directPairs[$key] = (object) [
                    'pair_key' => $key,
                    'u1' => $u1,
                    'u2' => $u2,
                    'label' => $userA->name . ' ↔ ' . $userB->name,
                    'sub' => ($userA->role_name ?? 'User') . ' ↔ ' . ($userB->role_name ?? 'User'),
                    'last_message' => Str::limit($m->message, 42),
                    'last_at' => Carbon::parse($m->created_at)->setTimezone('Asia/Kolkata')->format('d-m-Y h:i A'),
                    'count' => 1,
                ];
            } else {
                $directPairs[$key]->count++;
            }
        }
        $directPairs = collect(array_values($directPairs));

        $allGroups = DB::table('chat_groups')->orderByDesc('id')->get()->map(function ($g) {
            $g->members_count = DB::table('chat_group_members')->where('group_id', $g->id)->count();
            $g->member_names = DB::table('chat_group_members')
                ->join('users', 'chat_group_members.user_id', '=', 'users.id')
                ->where('chat_group_members.group_id', $g->id)
                ->pluck('users.name')
                ->implode(', ');
            $last = DB::table('chat_group_messages')->where('group_id', $g->id)->orderByDesc('id')->first();
            $g->last_message = $last ? Str::limit($last->message, 42) : 'No messages yet';
            $g->count = DB::table('chat_group_messages')->where('group_id', $g->id)->count();
            return $g;
        });

        $activeTitle = null;
        $activeSub = null;
        $activeGroup = null;
        $activeGroupMemberIds = [];
        $messages = collect();
        $allUsers = DB::table('users')
            ->leftJoin('roles', 'users.role_id', '=', 'roles.id')
            ->where('users.is_active', true)
            ->select('users.id', 'users.name', 'roles.name as role_name')
            ->orderBy('users.name')
            ->get();

        if ($pair = $request->query('pair')) {
            $selectedPair = $directPairs->firstWhere('pair_key', $pair);
            if ($selectedPair) {
                $activeTitle = $selectedPair->label;
                $activeSub = $selectedPair->sub . ' • ' . $selectedPair->count . ' message(s)';
                $u1 = $selectedPair->u1;
                $u2 = $selectedPair->u2;
                $messages = DB::table('chat_messages')
                    ->join('users as sender', 'chat_messages.sender_id', '=', 'sender.id')
                    ->where(function ($q) use ($u1, $u2) {
                        $q->where('sender_id', $u1)->where('receiver_id', $u2);
                    })
                    ->orWhere(function ($q) use ($u1, $u2) {
                        $q->where('sender_id', $u2)->where('receiver_id', $u1);
                    })
                    ->select('chat_messages.*', 'sender.name as sender_name')
                    ->orderBy('chat_messages.id')
                    ->get()
                    ->map(fn ($m) => (object) [
                        'sender_name' => $m->sender_name,
                        'is_right' => (int) $m->sender_id === $u2,
                        'message' => $m->message,
                        'attachment_url' => $m->attachment_url,
                        'time' => Carbon::parse($m->created_at)->setTimezone('Asia/Kolkata')->format('d-m-Y h:i A'),
                    ]);
            }
        } elseif ($gid = (int) $request->query('group_id')) {
            $grp = $allGroups->firstWhere('id', $gid);
            if ($grp) {
                $activeGroup = $grp;
                $activeGroupMemberIds = DB::table('chat_group_members')
                    ->where('group_id', $gid)
                    ->pluck('user_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
                $activeTitle = $grp->name . ' (Group)';
                $activeSub = $grp->member_names;
                $messages = DB::table('chat_group_messages')
                    ->join('users as sender', 'chat_group_messages.sender_id', '=', 'sender.id')
                    ->where('chat_group_messages.group_id', $gid)
                    ->select('chat_group_messages.*', 'sender.name as sender_name')
                    ->orderBy('chat_group_messages.id')
                    ->get()
                    ->map(fn ($m) => (object) [
                        'sender_name' => $m->sender_name,
                        'is_right' => false,
                        'message' => $m->message,
                        'attachment_url' => $m->attachment_url,
                        'time' => Carbon::parse($m->created_at)->setTimezone('Asia/Kolkata')->format('d-m-Y h:i A'),
                    ]);
            }
        }

        return view('chat.monitor', compact('directPairs', 'allGroups', 'activeTitle', 'activeSub', 'messages', 'activeGroup', 'activeGroupMemberIds', 'allUsers'));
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
                    'sender_name' => null,
                    'is_mine' => (int) $m->sender_id === $myId,
                    'message' => $m->message,
                    'attachment_url' => $m->attachment_url,
                    'is_read' => (bool) $m->is_read,
                    'time_12h' => $ist->format('h:i A'),
                    'date_label' => $dateLabel,
                ];
            });
    }

    private function fetchGroupConversation(int $myId, int $groupId)
    {
        $today = Carbon::today('Asia/Kolkata')->toDateString();
        $yesterday = Carbon::yesterday('Asia/Kolkata')->toDateString();

        return DB::table('chat_group_messages')
            ->join('users', 'chat_group_messages.sender_id', '=', 'users.id')
            ->where('chat_group_messages.group_id', $groupId)
            ->select('chat_group_messages.*', 'users.name as sender_name')
            ->orderBy('chat_group_messages.id')
            ->limit(200)
            ->get()
            ->map(function ($m) use ($myId, $today, $yesterday) {
                $ist = Carbon::parse($m->created_at)->setTimezone('Asia/Kolkata');
                $d = $ist->toDateString();
                $dateLabel = $d === $today ? 'Today' : ($d === $yesterday ? 'Yesterday' : $ist->format('d-m-Y'));

                return [
                    'id' => $m->id,
                    'sender_id' => (int) $m->sender_id,
                    'sender_name' => $m->sender_name,
                    'is_mine' => (int) $m->sender_id === $myId,
                    'message' => $m->message,
                    'attachment_url' => $m->attachment_url,
                    'is_read' => false,
                    'time_12h' => $ist->format('h:i A'),
                    'date_label' => $dateLabel,
                ];
            });
    }
}
