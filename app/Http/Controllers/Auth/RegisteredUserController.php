<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\VerificationMail;
use App\Models\User;
use Exception;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        // dd('Form submission');

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'name.required' => 'Name field cannot be empty',
            'email.unique' => 'Email field cannot be empty'
        ]);

         try{

        DB::beginTransaction(); //starting task like insert

      

        $otp = rand(100000, 999999);
        // $otp = sprintf('%06d', mt_rand(0, 999999));
        $verificationToken = Str::random(40);

        $user = new User(); //holding a new user table you want to insert a value into
        $user->name = $request->name;
        $user->email = $request->email;
        $user->password = Hash::make($request->password);
        // $user->role = 'user';

        // generate otp and token
        $user->email_verification_otp = $otp;
        $user->email_verification_token = $verificationToken;
        $user->save();

        Mail::to($user->email)->send(new VerificationMail($otp)); //creates a new instant class that would accept the otp.

        DB::commit(); //done with task and permenently commit to database

        dd('Email sent');
        // return redirect()->route('verify.otp', ['token' => $verificationToken])->with('success', 'We have sent you an OTP for your email verification'); //return to where you will enter otp. -> is called chaining statements together to get a particular statement. with is saved in a session

       } catch(Exception $e){
        DB::rollBack(); //if it couldn't send an email token this is where rollback comes in (undo task)
        //  return redirect()->back()->with('error', $e->getMessage());
        Log::error('User registration failed: ' . $e->getMessage()); //gets actual message on why your registration is failing
        dd('Failed', $e->getMessage());
       

       }

        // $user = User::create([
        //     // create a new row for a new user
        //     'name' => $request->name,
        //     'email' => $request->email,
        //     'password' => Hash::make($request->password),
        // ]);

        // event(new Registered($user));

        // Auth::login($user); 

        // return redirect(route('dashboard', absolute: false));
    }
}
