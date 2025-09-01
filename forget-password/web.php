//Forget Password
    Route::get('/forget-password', [FrontAuthController::class, 'forgetPassword'])->name('front_forget_password');
    Route::post('/forget-password-otp', [FrontAuthController::class, 'forgetPasswordSendOtp'])->name('front_send_forget_passwordotp');
    Route::post('/password-verify-otp', [FrontAuthController::class, 'forgetPasswordUpdate'])->name('front_forget_password_update');