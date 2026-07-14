<?php
// app/Http/Controllers/Api/UserApplianceApiController.php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserAppliance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
 use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function profile(Request $request)
    {
        $user = $request->user(); // authenticated user
    
        $today = Carbon::today();
    
        // Stats from user_appliances
        $totalDevices = $user->appliances()->count();
    
        $activeWarranties = $user->appliances()
            ->with('warranty:id,months')
            ->get()
            ->filter(function ($ua) use ($today) {
        
                if (!$ua->purchase_date || !$ua->warranty?->months) {
                    return false;
                }
        
                $expiry = Carbon::parse($ua->purchase_date)
                    ->addMonths($ua->warranty->months)
                    ->startOfDay();
        
                return $expiry->gte($today);
            })
            ->count();
    
    
        $categories = $user->appliances()
            ->distinct('category_id')
            ->count('category_id');
    
        return response()->json([
              'code'=>200,
            'profile_stats' => [
                'total_devices'    => $totalDevices,
                'active_warranties'=>  $activeWarranties,
                'categories'       => $categories,
            ],
        
            'profile' => [
                'name'        => $user->name,
                'email'       => $user->email,
                'member_since'=> $user->created_at->format('F Y'),
                'profile_pic_url' =>  $user->profile_pic,
            ]
        ]);
    }
    
    
    public function updateProfile(Request $request)
    {
        $user = $request->user();
    
        $request->validate([
            'name'  => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
        ]);
    
        $user->update([
            'name'  => $request->name,
            'email' => $request->email,
        ]);
    
        return response()->json([
             'code'=>200,
            'message' => 'Profile updated successfully',
            'profile' => [
                'name'  => $user->name,
                'email' => $user->email,
            ]
        ]);
    }

    public function changePassword(Request $request)
        {
            $user = $request->user();

            //Validate new password only
            $request->validate([
                'new_password' => 'required|string|min:6',
            ]);
        
            // Prevent reusing same password
            if (Hash::check($request->new_password, $user->password)) {
                return response()->json([
                     'code'=>422,
                    'message' => 'New password must be different from old password'
                ], 422);
            }
        
            // Update password
            $user->update([
                'password' => Hash::make($request->new_password),
            ]);
        
            //  Optional: logout from all devices
            //$user->tokens()->delete();
        
            return response()->json([
                 'code'=>200,
                'message' => 'Password updated successfully. Please login again.'
            ]);
        }
        
        
    public function uploadProfilePicture(Request $request)
    {
        $user = $request->user();
    
        $request->validate([
            'profile_pic' => 'required|image|mimes:jpg,jpeg,png|max:2048',
        ]);
    
        // Delete old picture if exists
        if ($user->profile_pic && Storage::disk('public')->exists($user->profile_pic)) {
            Storage::disk('public')->delete($user->profile_pic);
        }
    
        // Store new picture
        $path = $request->file('profile_pic')
            ->store('profile_pics', 'public');
    
        // Save path in DB
        $user->update([
            'profile_pic' => $path,
        ]);
    
        return response()->json([
             'code'=>200,
            'message' => 'Profile picture updated successfully',
            'profile_pic_url' =>   $path,
        ]);
    }
    
    public function faq()
    {
        return response()->json([
            'code'=>200,
            'faqs' => [
                [
                    'question' => 'What is this app used for?',
                    'answer'   => 'This app helps you track warranties of your electronic devices, kitchen appliances, and personal gadgets. You can store purchase details, upload bills, and get timely reminders before warranties expire.',
                ],
                [
                    'question' => 'Which devices can I add?',
                    'answer'   => 'You can add electronics, kitchen appliances, and personal gadgets such as TVs, ACs, washing machines, chimneys, mobiles, laptops, and similar items.',
                ],
                [
                    'question' => 'How can I add a device?',
                    'answer'   => 'Devices can be added manually or by uploading the purchase bill or invoice. You can also edit device details anytime.',
                ],
                [
                    'question' => 'Can I change the warranty duration manually?',
                    'answer'   => 'Yes. Warranty duration and expiry dates can be edited manually to match brand-specific terms or extended warranties.',
                ],
                [
                    'question' => 'Will I get reminders before warranty expiry?',
                    'answer'   => 'Yes. By default, reminders are sent 30 days before expiry. Notifications are available in-app, and email alerts can be enabled from settings.',
                ],
                [
                    'question' => 'Does the app support AMC or extended warranty tracking?',
                    'answer'   => 'Yes. You can track AMC and extended warranty details and receive reminders before they expire.',
                ],
                [
                    'question' => 'Is my data stored securely?',
                    'answer'   => 'Your device details and uploaded bills are stored securely. Bills may be stored on servers only to support backup and reminder services.',
                ],
                [
                    'question' => 'Do you share my data with third parties?',
                    'answer'   => 'Only limited data may be shared with trusted partners for extended warranty or AMC services, and never without relevance to the service.',
                ],
                [
                    'question' => 'Is the app free to use?',
                    'answer'   => 'Yes. The free version allows you to add up to 5 devices with basic warranty reminders.',
                ],
                [
                    'question' => 'What do I get with the premium plan?',
                    'answer'   => 'The premium plan offers unlimited devices, bill uploads, email alerts, AMC reminders, and priority support.',
                ],
                [
                    'question' => 'Who can use this app?',
                    'answer'   => 'The app is designed for everyone, including individual users, families, and anyone who wants to manage multiple device warranties easily.',
                ],
                [
                    'question' => 'How can I contact support?',
                    'answer'   => 'You can reach our support team via email or WhatsApp.',
                ],
            ]
        ]);

    }
    
         public function privacyPolicy()
        {
             return response()->json([
            'code'=>200,
            'content' => [ 
             
                '<html>
                <head>
                    <title>Privacy Policy</title>
                    <meta name="viewport" content="width=device-width, initial-scale=1">
                    <style>
                        body {
                            font-family: Arial, sans-serif;
                            line-height: 1.6;
                            padding: 16px;
                            color: #333;
                        }
                        h1, h2 {
                            color: #222;
                        }
                        p {
                            margin-bottom: 12px;
                        }
                    </style>
                </head>
                <body>
        
                <h1>Privacy Policy</h1>
        
                <p>Your privacy is important to us. This Privacy Policy explains how we collect, use, and protect your information when you use our Warranty Tracking application.</p>
        
                <h2>1. Information We Collect</h2>
                <p>We collect information that you provide directly to us, including name, email address, device details, purchase dates, warranty duration, and uploaded bills or invoices.</p>
        
                <h2>2. How We Use Your Information</h2>
                <p>Your information is used to manage warranties, calculate expiry dates, send reminders, and improve app functionality.</p>
        
                <h2>3. Data Storage and Security</h2>
                <p>All data is stored securely using industry-standard security practices. Uploaded documents are stored only to support warranty tracking services.</p>
        
                <h2>4. Data Sharing</h2>
                <p>We do not sell or rent your personal data. Limited data may be shared with trusted partners only when required for warranty-related services.</p>
        
                <h2>5. Notifications</h2>
                <p>The app may send notifications related to warranty reminders and important account updates.</p>
        
                <h2>6. Your Choices</h2>
                <p>You can update your information, manage devices, or request account deletion by contacting support.</p>
        
                <h2>7. Changes to This Policy</h2>
                <p>This Privacy Policy may be updated from time to time. Updates will be reflected within the app.</p>
        
                <h2>8. Contact Us</h2>
                <p>If you have any questions, contact us at <strong>support@warrantrack.in</strong>.</p>
        
                </body>
                </html>' 
            ]
            ]);
        }

     public function  about_us()
        {
             return response()->json([
                'code'=> 200,
                'content'=> [
                    '<html>
                            <head>
                                <title>About Us</title>
                                <meta name="viewport" content="width=device-width, initial-scale=1">
                                <style>
                                    body {
                                        font-family: Arial, sans-serif;
                                        line-height: 1.6;
                                        padding: 16px;
                                        color: #333;
                                    }
                                    h1, h2 {
                                        color: #222;
                                    }
                                    p {
                                        margin-bottom: 12px;
                                    }
                                </style>
                            </head>
                            <body>
            
                            <h1>About Us</h1>
            
                            <p>WarranTrack is a smart warranty tracking platform designed to help you manage all your product warranties in one place. We make sure you never miss an important warranty expiry again.</p>
            
                            <h2>What We Do</h2>
                            <p>Our app allows users to add multiple appliances, store purchase details, upload warranty bills, and track warranty validity effortlessly. We automatically calculate expiry dates and send timely reminders before warranties expire.</p>
            
                            <h2>Why WarranTrack</h2>
                            <p>Managing multiple warranties can be confusing. WarranTrack simplifies this by bringing all your warranties together in a single, easy-to-use app with smart reminders.</p>
            
                            <h2>Who Is It For</h2>
                            <p>WarranTrack is built for individuals, families, and anyone who owns multiple electronic devices or appliances and wants a simple way to manage warranties.</p>
            
                            <h2>Our Mission</h2>
                            <p>Our mission is to help users stay worry-free by ensuring they never lose warranty benefits due to missed expiry dates.</p>
            
                            <h2>Contact Us</h2>
                            <p>If you have feedback or questions, feel free to reach out to us at <strong>support@warrantrack.in</strong>.</p>
            
                            </body>
                            </html>'
                ]
                 ]);
            
        }
   
}
