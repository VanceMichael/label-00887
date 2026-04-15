<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Exceptions\BusinessException;
use Illuminate\Support\Facades\DB;

class ContactController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        
        $contacts = $user->contacts()
            ->select('users.id', 'users.username', 'users.email', 'users.avatar', 'users.status')
            ->orderBy('users.username')
            ->get();

        return $this->success($contacts);
    }

    public function destroy($id)
    {
        $user = auth()->user();
        
        $contact = $user->contacts()->where('users.id', $id)->first();
        
        if (!$contact) {
            return $this->error('联系人不存在', 'CONTACT_NOT_FOUND', 404);
        }

        DB::transaction(function () use ($user, $id) {
            Contact::where('user_id', $user->id)->where('contact_id', $id)->delete();
            Contact::where('user_id', $id)->where('contact_id', $user->id)->delete();
        });

        return $this->success(null, '删除成功');
    }
}
