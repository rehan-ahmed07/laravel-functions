
    //Forget Password
    public function forgetPassword()
    {
        $data['pageTitle'] = 'Forget Password | ' . site_title();
        return view('front.auth.forget_password', $data);
    }
    public function forgetPasswordSendOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
        ]);

        if ($validator->fails()) {
            return response()->json(['type' => 'error', 'text' => $validator->errors()->all()]);
        }
        if (User::where('email', $request->email)->exists()) {

            $otp = mt_rand(100000, 999999);

            Otp::updateOrCreate(
                ['email' => $request->email],
                ['otp' => $otp, 'expires_at' => Carbon::now()->addMinutes(10)]
            );
            $userData = array(
                'otp' => $otp,
                'email' => $request->email
            );
            try {
                Mail::to($request->email)->send(new ForgetPasswordMail($userData));
            } catch (\Exception $e) {
                return response()->json(['type' => 'error', 'text' => 'OTP not sent']);
            }

            return response()->json(['type' => 'success', 'text' => 'OTP sent successfully']);
        } else {
            return response()->json(['type' => 'error', 'text' => 'Invalid Email.']);
        }
    }
    public function forgetPasswordUpdate(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'otp' => 'required',
            'password' => 'required|confirmed|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['type' => 'error', 'text' => $validator->errors()->all()]);
        }
        $otpRecord = Otp::where('email', $request->email)
            ->where('otp', $request->otp)
            ->first();
        if ($otpRecord) {
            if ($otpRecord->expires_at < now()) {
                $otpRecord->delete();
                return response()->json(['type' => 'error', 'text' => 'OTP expired!']);
            } else {
                $user = User::where('email', $request->email)->first();
                if ($user) {
                    $user->password = bcrypt($request->password);
                    $user->save();
                    $otpRecord->delete();
                    return response()->json(['type' => 'success', 'text' => 'Password Updated Successfully']);
                } else {
                    return response()->json(['type' => 'error', 'text' => 'User Not Found']);
                }
            }
        } else {
            return response()->json(['type' => 'error', 'text' => 'OTP not matched!']);
        }
    }