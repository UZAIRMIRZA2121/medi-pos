<?php
namespace App\Http\Controllers;
use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index() { return view('customers.index'); }
    public function apiIndex() { return response()->json(Customer::orderBy("id", "desc")->get()->append('balance')); }
    public function store(Request $request) {
        $data = $request->validate(["name" => "required|string", "phone" => "required|string", "email" => "nullable|email", "age" => "nullable|integer", "gender" => "nullable|string", "address" => "nullable|string"]);
        $user = auth()->user();
        $data['user_id'] = $user->parent_id ?: $user->id;
        
        // Prevent duplicate by phone
        if (!empty($data['phone']) && $data['phone'] !== '-') {
            $existing = Customer::where('user_id', $data['user_id'])->where('phone', $data['phone'])->first();
            if ($existing) {
                return response()->json($existing);
            }
        }

        $customer = Customer::create($data);
        return response()->json($customer);
    }
    public function show(Customer $customer) { return response()->json($customer); }
    public function update(Request $request, Customer $customer) {
        $data = $request->validate(["name" => "required|string", "phone" => "required|string", "email" => "nullable|email", "age" => "nullable|integer", "gender" => "nullable|string", "address" => "nullable|string"]);
        $user = auth()->user();
        $data['user_id'] = $user->parent_id ?: $user->id;
        $customer->update($data);
        return response()->json($customer);
    }
    public function destroy(Customer $customer) {
        $customer->delete();
        return response()->json(["message" => "Deleted"]);
    }
}