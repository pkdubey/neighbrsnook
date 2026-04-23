<?php

namespace App\Http\Controllers;

use App\Models\ContactUs;
use App\Models\Faq;
use App\Models\AboutUs;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rule;
use App\Services\mail;
use App\Services\MailService;

class InfoController extends Controller
{

    // 🔒 Contact Us Submission API
    public function contactUsSubmit(Request $request)
    {
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'phone_no' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'message' => 'required|string|max:2000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        $contact = ContactUs::create([
            'user_id' => $user->id,
            'phone_no' => $request->input('phone_no'),
            'email' => $request->input('email'),
            'message' => $request->input('message'),
        ]);

        if ($contact) {
            return response()->json([
                'status' => true,
                'code' => 201,
                'message' => 'Your query has been submitted successfully.',
            ], 201);
        }

        return response()->json([
            'status' => false,
            'code' => 500,
            'message' => 'Something went wrong.',
        ], 500);
    }

    // 📚 Get All FAQs (encrypted response)
    public function getFaqList(Request $request)
    {
        $faqs = Faq::where('status', 1)
            ->where('is_deleted', 0)
            ->orderBy('sort_order')
            ->get([
                'id',
                'question',
                'answer',
                'sort_order'
            ]);

        return response()->json([
            'status' => true,
            'code' => 200,
            'data' => self::encryptData($faqs),
        ]);
    }

    // ℹ️ Get About Us Content (encrypted response)
    public function getAboutUs()
    {
        $about = AboutUs::where('status', 1)->latest()->first(['id', 'content']);

        return response()->json([
            'status' => true,
            'code' => 200,
            'data' => self::encryptData($about),
        ]);
    }

    // 🔐 Encrypt data using Crypt
    public static function encryptData($data)
    {
        try {
            return Crypt::encrypt(json_encode($data));
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'code' => 500,
                'error' => 'Encryption failed!',
            ], 500);
        }
    }

    public function FaqAdminList()
    {
        $faq = Faq::where('is_deleted', 0)->orderBy('sort_order')->get();
        return view('admin.settings.faq.index', compact('faq'));
    }

    public function FaqForm($id = null)
    {
        $faq = null;
        if ($id) {
            $faq = Faq::findOrFail($id);
        }
        return view('admin.settings.faq.form', compact('faq'));
    }

    public function FaqSave(Request $request)
    {
        $id = $request->id;

        // Use Laravel's built-in validation with Rule::unique
        $validator = Validator::make($request->all(), [
            'question' => 'required|string',
            'answer' => 'required|string',
            'sort_order' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('faqs', 'sort_order')
                    ->where('is_deleted', 0)
                    ->ignore($id)
            ],
            'status' => 'required|in:0,1',
        ], [
            'sort_order.unique' => 'Sort order :input is already in use by another FAQ.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $data = [
            'question' => $request->question,
            'answer' => $request->answer,
            'sort_order' => $request->sort_order,
            'status' => $request->status,
            'updated_by' => Auth::id(),
        ];

        if ($id) {
            // Update
            Faq::where('id', $id)->update($data);
        } else {
            // Create
            $data['created_by'] = Auth::id();
            $data['is_deleted'] = 0;
            Faq::create($data);
        }

        return redirect()->route('admin.faq.index')->with('success', 'FAQ saved successfully.');
    }

    public function AdminIndex()
	{
		$datas = ContactUs::with(['user.neighborhood', 'user.city'])
			->orderBy('created_at', 'desc')
			->paginate(10);

		return view('admin.contact.index', compact('datas'));
	}

    public function AdminView($id)
    {
        $data = ContactUs::with('user')->findOrFail($id);
        return view('admin.contact.view', compact('data'));
    }

 public function AdminProcessUpdate(Request $request)
{
    $validated = $request->validate([
        'id' => 'required',
        'status' => 'required|in:0,1',
        'remarks' => 'nullable|string|max:500',
    ]);

    $contact = ContactUs::findOrFail($request->id);

    $contact->status = $request->status;
    $contact->remarks = $request->remarks;
    $contact->processed_on = now();
    $contact->save();

    // Safe user name
    $name = $contact->user->name ?? 'User';

    $to = $contact->email;

    $subject = 'Neighbrsnook Support - Regarding your recent message';

    $message = "
        Dear $name,<br><br>
        Thank you for contacting us.<br>
        The response to your message is:<br><br>
        <strong>{$request->remarks}</strong>
    ";

    try {
        (new MailService())->mail($to, $subject, $message);
    } catch (\Exception $e) {
        \Log::error('Mail send error: '.$e->getMessage());
    }

    return redirect()->route('admin.index')->with('success', 'Contact status updated successfully.');
}

}
