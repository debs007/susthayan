<?php

namespace App\Mcp\Tools\People;

use App\Mcp\Tools\AdminTool;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Sends an in-app notification to one user (shown in their app notifications) - same as Notifications > Send. Show the user the exact text before sending.')]
class SendCustomerNotification extends AdminTool
{
    protected bool $writes = true;

    public function schema(JsonSchema $schema): array
    {
        return [
            'user_id' => $schema->integer()->required(),
            'title' => $schema->string()->required(),
            'message' => $schema->string()->required(),
        ];
    }

    protected function perform(Request $request, User $admin): Response
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'title' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $recipient = User::findOrFail($data['user_id']);

        $notification = Notification::create([
            'user_id' => $recipient->id,
            'type' => 'admin',
            'title' => $data['title'],
            'message' => $data['message'],
            'is_read' => false,
        ]);

        return $this->json(['sent_to' => $recipient->name, 'notification_id' => $notification->id]);
    }
}
