<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [
        // 'App\Model' => 'App\Policies\ModelPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();
        //Admin permission check Start
        Gate::define('isAdmin', function ($user) {
            if ($user->isAdmin == 'yes') {
                return true;
            }
        });
        //Admin permission check End

        Gate::define('manage_introduction', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_introduction == 'yes') {
                return true;
            }
        });

        Gate::define('manage_introduction_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_introduction_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_free_offering', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_free_offering == 'yes') {
                return true;
            }
        });

        Gate::define('manage_free_offering_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_free_offering_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_institute_feature', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_institute_feature == 'yes') {
                return true;
            }
        });

        Gate::define('manage_institute_feature_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_institute_feature_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_institute_feature_detail', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_institute_feature_detail == 'yes') {
                return true;
            }
        });

        Gate::define('manage_institute_feature_detail_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_institute_feature_detail_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_institute_feature_detail_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_institute_feature_detail_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_institute_feature_detail_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_institute_feature_detail_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_institute_feature_detail_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_institute_feature_detail_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_exam_feature', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_exam_feature == 'yes') {
                return true;
            }
        });

        Gate::define('manage_exam_feature_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_exam_feature_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_slider', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_slider == 'yes') {
                return true;
            }
        });

        Gate::define('manage_slider_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_slider_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_slider_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_slider_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_slider_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_slider_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_slider_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_slider_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_startup_preparation', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_startup_preparation == 'yes') {
                return true;
            }
        });

        Gate::define('manage_startup_preparation_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_startup_preparation_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_startup_preparation_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_startup_preparation_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_startup_preparation_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_startup_preparation_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_live_class_consultation', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_live_class_consultation == 'yes') {
                return true;
            }
        });

        Gate::define('manage_live_class_consultation_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_live_class_consultation_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_other_content', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_other_content == 'yes') {
                return true;
            }
        });

        Gate::define('manage_other_content_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_other_content_edit == 'yes') {
                return true;
            }
        });
        
        Gate::define('manage_demo_class', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_demo_class == 'yes') {
                return true;
            }
        });

        Gate::define('manage_demo_class_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_demo_class_add == 'yes') {
                return true;
            }
        });
        
        Gate::define('manage_demo_class_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_demo_class_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_demo_class_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_demo_class_delete == 'yes') {
                return true;
            }
        });
        Gate::define('manage_landing_page', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_landing_page == 'yes') {
                return true;
            }
        });

        Gate::define('manage_landing_page_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_landing_page_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_blog', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_blog == 'yes') {
                return true;
            }
        });

        Gate::define('manage_blog_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_blog_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_blog_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_blog_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_blog_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_blog_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_blog_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_blog_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_faq', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_faq == 'yes') {
                return true;
            }
        });

        Gate::define('manage_faq_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_faq_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_faq_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_faq_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_faq_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_faq_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_faq_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_faq_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_about_us', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_about_us == 'yes') {
                return true;
            }
        });

        Gate::define('manage_about_us_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_about_us_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_why_us', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_why_us == 'yes') {
                return true;
            }
        });

        Gate::define('manage_why_us_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_why_us_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_general_setting', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_general_setting == 'yes') {
                return true;
            }
        });

        Gate::define('manage_general_setting_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_general_setting_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_terms_and_condition', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_terms_and_condition == 'yes') {
                return true;
            }
        });

        Gate::define('manage_terms_and_condition_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_terms_and_condition_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_refund_and_cancellation', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_refund_and_cancellation == 'yes') {
                return true;
            }
        });

        Gate::define('manage_refund_and_cancellation_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_refund_and_cancellation_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_privacy_policy', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_privacy_policy == 'yes') {
                return true;
            }
        });

        Gate::define('manage_privacy_policy_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_privacy_policy_edit == 'yes') {
                return true;
            }
        });
        
        Gate::define('manage_cookie_policy', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_cookie_policy == 'yes') {
                return true;
            }
        });

        Gate::define('manage_cookie_policy_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_cookie_policy_edit == 'yes') {
                return true;
            }
        });
        
        Gate::define('manage_disclaimer', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_disclaimer == 'yes') {
                return true;
            }
        });

        Gate::define('manage_disclaimer_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_disclaimer_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_newsletter', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_newsletter == 'yes') {
                return true;
            }
        });

        Gate::define('manage_newsletter_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_newsletter_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_newsletter_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_newsletter_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_newsletter_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_newsletter_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_newsletter_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_newsletter_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_newsletter_subscription', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_newsletter_subscription == 'yes') {
                return true;
            }
        });

        Gate::define('manage_newsletter_subscription_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_newsletter_subscription_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_news', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_news == 'yes') {
                return true;
            }
        });

        Gate::define('manage_news_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_news_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_news_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_news_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_news_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_news_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_news_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_news_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_app_download_request', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_app_download_request == 'yes') {
                return true;
            }
        });

        Gate::define('manage_app_download_request_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_app_download_request_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_app_download_request_send', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_app_download_request_send == 'yes') {
                return true;
            }
        });

        Gate::define('manage_contact_us', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_contact_us == 'yes') {
                return true;
            }
        });

        Gate::define('manage_contact_us_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_contact_us_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_contact_enquiries', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_contact_enquiries == 'yes') {
                return true;
            }
        });

        Gate::define('manage_contact_enquiries_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_contact_enquiries_delete == 'yes') {
                return true;
            }
        });

        Gate::define('callback_request', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->callback_request == 'yes') {
                return true;
            }
        });

        Gate::define('callback_request_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->callback_request_delete == 'yes') {
                return true;
            }
        });

        Gate::define('website_abuse_reports', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->website_abuse_reports == 'yes') {
                return true;
            }
        });

        Gate::define('website_abuse_reports_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->website_abuse_reports_status == 'yes') {
                return true;
            }
        });

        Gate::define('website_abuse_reports_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->website_abuse_reports_delete == 'yes') {
                return true;
            }
        });


        Gate::define('manage_current_affair', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_current_affair == 'yes') {
                return true;
            }
        });

        Gate::define('manage_current_affair_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_current_affair_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_current_affair_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_current_affair_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_current_affair_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_current_affair_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_current_affair_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_current_affair_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_upcoming_exam', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_upcoming_exam == 'yes') {
                return true;
            }
        });

        Gate::define('manage_upcoming_exam_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_upcoming_exam_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_upcoming_exam_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_upcoming_exam_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_upcoming_exam_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_upcoming_exam_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_upcoming_exam_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_upcoming_exam_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_team_category', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_team_category == 'yes') {
                return true;
            }
        });

        Gate::define('manage_team_category_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_team_category_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_team_category_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_team_category_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_team_category_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_team_category_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_team', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_team == 'yes') {
                return true;
            }
        });

        Gate::define('manage_team_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_team_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_team_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_team_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_team_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_team_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_join_team_request', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_join_team_request == 'yes') {
                return true;
            }
        });

        Gate::define('manage_join_team_request_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_join_team_request_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_book_demo_request', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_book_demo_request == 'yes') {
                return true;
            }
        });

        Gate::define('manage_book_demo_request_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_book_demo_request_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_book_demo_content', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_book_demo_content == 'yes') {
                return true;
            }
        });

        Gate::define('manage_book_demo_content_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_book_demo_content_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_help_centre', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_help_centre == 'yes') {
                return true;
            }
        });

        Gate::define('manage_help_centre_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_help_centre_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_help_centre_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_help_centre_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_help_centre_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_help_centre_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_help_centre_information', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_help_centre_information == 'yes') {
                return true;
            }
        });

        Gate::define('manage_help_centre_information_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_help_centre_information_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_media_press', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_media_press == 'yes') {
                return true;
            }
        });

        Gate::define('manage_media_press_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_media_press_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_media_press_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_media_press_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_media_press_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_media_press_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_role_group', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_role_group == 'yes') {
                return true;
            }
        });

        Gate::define('manage_role_group_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_role_group_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_role_group_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_role_group_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_role_group_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_role_group_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_role_group_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_role_group_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_role_user', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_role_user == 'yes') {
                return true;
            }
        });

        Gate::define('manage_role_user_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_role_user_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_role_user_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_role_user_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_role_user_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_role_user_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_role_user_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_role_user_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_grade_system', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_grade_system == 'yes') {
                return true;
            }
        });

        Gate::define('manage_grade_system_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_grade_system_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_grade_system_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_grade_system_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_grade_system_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_grade_system_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_grade_system_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_grade_system_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_percentage_system', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_percentage_system == 'yes') {
                return true;
            }
        });

        Gate::define('manage_percentage_system_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_percentage_system_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_percentage_system_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_percentage_system_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_percentage_system_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_percentage_system_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_percentage_system_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_percentage_system_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_state', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_state == 'yes') {
                return true;
            }
        });

        Gate::define('manage_state_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_state_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_state_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_state_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_state_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_state_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_state_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_state_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_city', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_city == 'yes') {
                return true;
            }
        });

        Gate::define('manage_city_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_city_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_city_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_city_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_city_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_city_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_city_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_city_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_api', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_api == 'yes') {
                return true;
            }
        });

        Gate::define('manage_api_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_api_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_api_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_api_status == 'yes') {
                return true;
            }
        });

        Gate::define('live_stream_permissions', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->live_stream_permissions == 'yes') {
                return true;
            }
        });

        Gate::define('live_stream_permissions_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->live_stream_permissions_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_seo_setting', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_seo_setting == 'yes') {
                return true;
            }
        });

        Gate::define('manage_seo_setting_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_seo_setting_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_coupon', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_coupon == 'yes') {
                return true;
            }
        });

        Gate::define('manage_coupon_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_coupon_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_coupon_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_coupon_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_coupon_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_coupon_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_coupon_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_coupon_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_coupon_send', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_coupon_send == 'yes') {
                return true;
            }
        });

        Gate::define('manage_coupon_history', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_coupon_history == 'yes') {
                return true;
            }
        });

        Gate::define('manage_teacher', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_teacher == 'yes') {
                return true;
            }
        });

        Gate::define('manage_teacher_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_teacher_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_teacher_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_teacher_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_teacher_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_teacher_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_teacher_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_teacher_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_teacher_aggrement', function ($user) {
            if ($user->isAdmin == 'yes' || (json_decode($user->permission)->manage_teacher_aggrement ?? 'no') == 'yes') {
                return true;
            }
        });

        Gate::define('manage_teacher_aggrement_edit', function ($user) {
            if ($user->isAdmin == 'yes' || (json_decode($user->permission)->manage_teacher_aggrement_edit ?? 'no') == 'yes') {
                return true;
            }
        });

        Gate::define('manage_content_writer_agreement', function ($user) {
            return $user->isAdmin === 'yes' || (json_decode($user->permission)->manage_content_writer_agreement ?? 'no') === 'yes';
        });

        Gate::define('manage_content_writer_agreement_edit', function ($user) {
            return $user->isAdmin === 'yes' || (json_decode($user->permission)->manage_content_writer_agreement_edit ?? 'no') === 'yes';
        });

        Gate::define('manage_teacher_on_call_term', function ($user) {
            return $user->isAdmin === 'yes'
                || (json_decode($user->permission)->manage_teacher_on_call_term ?? 'no') === 'yes';
        });

        Gate::define('manage_teacher_on_call_term_edit', function ($user) {
            return $user->isAdmin === 'yes'
                || (json_decode($user->permission)->manage_teacher_on_call_term_edit ?? 'no') === 'yes';
        });

        Gate::define('manage_teacher_type', function ($user) {
            return $user->isAdmin === 'yes'
                || (json_decode($user->permission)->manage_teacher_type ?? 'no') === 'yes';
        });

        Gate::define('manage_teacher_type_add', function ($user) {
            return $user->isAdmin === 'yes'
                || (json_decode($user->permission)->manage_teacher_type_add ?? 'no') === 'yes';
        });

        Gate::define('manage_teacher_type_edit', function ($user) {
            return $user->isAdmin === 'yes'
                || (json_decode($user->permission)->manage_teacher_type_edit ?? 'no') === 'yes';
        });

        Gate::define('manage_teacher_type_delete', function ($user) {
            return $user->isAdmin === 'yes'
                || (json_decode($user->permission)->manage_teacher_type_delete ?? 'no') === 'yes';
        });

        Gate::define('pending_teacher_registration', function ($user) {
            return $user->isAdmin === 'yes'
                || (json_decode($user->permission)->pending_teacher_registration ?? 'no') === 'yes';
        });

        Gate::define('pending_teacher_registration_add', function ($user) {
            return $user->isAdmin === 'yes'
                || (json_decode($user->permission)->pending_teacher_registration_add ?? 'no') === 'yes';
        });

        Gate::define('pending_teacher_registration_status', function ($user) {
            return $user->isAdmin === 'yes'
                || (json_decode($user->permission)->pending_teacher_registration_status ?? 'no') === 'yes';
        });

        Gate::define('pending_teacher_registration_delete', function ($user) {
            return $user->isAdmin === 'yes'
                || (json_decode($user->permission)->pending_teacher_registration_delete ?? 'no') === 'yes';
        });

        Gate::define('manage_teacher_records', function ($user) {
            return $user->isAdmin === 'yes'
                || (json_decode($user->permission)->manage_teacher_records ?? 'no') === 'yes';
        });

        Gate::define('manage_transaction_summary', function ($user) {
            return $user->isAdmin === 'yes'
                || (json_decode($user->permission)->manage_transaction_summary ?? 'no') === 'yes';
        });

        Gate::define('manage_payout', function ($user) {
            return $user->isAdmin === 'yes'
                || (json_decode($user->permission)->manage_payout ?? 'no') === 'yes';
        });

        Gate::define('teachers_test_summary', function ($user) {
            return $user->isAdmin === 'yes'
                || (json_decode($user->permission)->teachers_test_summary ?? 'no') === 'yes';
        });

        Gate::define('manage_pending_question', function ($user) {
            return $user->isAdmin === 'yes'
                || (json_decode($user->permission)->manage_pending_question ?? 'no') === 'yes';
        });

        Gate::define('manage_pending_question_status', function ($user) {
            return $user->isAdmin === 'yes'
                || (json_decode($user->permission)->manage_pending_question_status ?? 'no') === 'yes';
        });

        Gate::define('manage_teacher_question_payment', function ($user) {
            return $user->isAdmin === 'yes'
                || (json_decode($user->permission)->manage_teacher_question_payment ?? 'no') === 'yes';
        });

        Gate::define('manage_teacher_question_payment_status', function ($user) {
            return $user->isAdmin === 'yes'
                || (json_decode($user->permission)->manage_teacher_question_payment_status ?? 'no') === 'yes';
        });

        Gate::define('manage_teacher_test_payment', function ($user) {
            return $user->isAdmin === 'yes'
                || (json_decode($user->permission)->manage_teacher_test_payment ?? 'no') === 'yes';
        });

        Gate::define('manage_teacher_test_payment_status', function ($user) {
            return $user->isAdmin === 'yes'
                || (json_decode($user->permission)->manage_teacher_test_payment_status ?? 'no') === 'yes';
        });

        Gate::define('teacher_availability', function ($user) {
            return $user->isAdmin === 'yes'
                || (json_decode($user->permission)->teacher_availability ?? 'no') === 'yes';
        });

        Gate::define('teacher_feedback', function ($user) {
            return $user->isAdmin === 'yes'
                || (json_decode($user->permission)->teacher_feedback ?? 'no') === 'yes';
        });

        Gate::define('teacher_feedback_status', function ($user) {
            return $user->isAdmin === 'yes'
                || (json_decode($user->permission)->teacher_feedback_status ?? 'no') === 'yes';
        });

        Gate::define('manage_sms_template', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_sms_template == 'yes') {
                return true;
            }
        });

        Gate::define('manage_sms_template_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_sms_template_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_sms_template_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_sms_template_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_email_template', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_email_template == 'yes') {
                return true;
            }
        });

        Gate::define('manage_email_template_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_email_template_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_email_template_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_email_template_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_gst_setting', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_gst_setting == 'yes') {
                return true;
            }
        });

        Gate::define('manage_gst_setting_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_gst_setting_edit == 'yes') {
                return true;
            }
        });

        Gate::define('invoice_setting', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->invoice_setting == 'yes') {
                return true;
            }
        });

        Gate::define('invoice_setting_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->invoice_setting_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_testimonial', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_testimonial == 'yes') {
                return true;
            }
        });

        Gate::define('manage_testimonial_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_testimonial_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_testimonial_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_testimonial_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_testimonial_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_testimonial_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_testimonial_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_testimonial_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_noticeboard', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_noticeboard == 'yes') {
                return true;
            }
        });

        Gate::define('manage_noticeboard_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_noticeboard_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_noticeboard_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_noticeboard_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_noticeboard_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_noticeboard_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_noticeboard_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_noticeboard_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_student', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_student == 'yes') {
                return true;
            }
        });

        Gate::define('manage_student_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_student_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_student_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_student_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_student_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_student_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_student_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_student_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_student_password', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_student_password == 'yes') {
                return true;
            }
        });

        Gate::define('manage_student_send_sms_email', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_student_send_sms_email == 'yes') {
                return true;
            }
        });

        Gate::define('manage_student_report', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_student_report == 'yes') {
                return true;
            }
        });

        Gate::define('manage_student_order', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_student_order == 'yes') {
                return true;
            }
        });

        Gate::define('manage_student_payment_history', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_student_payment_history == 'yes') {
                return true;
            }
        });

        Gate::define('manage_student_bulk_upload', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_student_bulk_upload == 'yes') {
                return true;
            }
        });

        Gate::define('manage_student_bulk_upload_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_student_bulk_upload_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_student_import', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_student_import == 'yes') {
                return true;
            }
        });

        Gate::define('manage_student_import_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_student_import_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_student_order_history', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_student_order_history == 'yes') {
                return true;
            }
        });

        Gate::define('manage_student_order_history_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_student_order_history_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_student_wallet', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_student_wallet == 'yes') {
                return true;
            }
        });

        Gate::define('manage_student_wallet_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_student_wallet_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_student_wallet_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_student_wallet_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_student_welcome_bonus', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_student_welcome_bonus == 'yes') {
                return true;
            }
        });

        Gate::define('manage_student_welcome_bonus_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_student_welcome_bonus_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_orders', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_orders == 'yes') {
                return true;
            }
        });

        Gate::define('manage_orders_invoice', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_orders_invoice == 'yes') {
                return true;
            }
        });

        Gate::define('manage_orders_cancel', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_orders_cancel == 'yes') {
                return true;
            }
        });

        Gate::define('manage_orders_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_orders_delete == 'yes') {
                return true;
            }
        });

        Gate::define('cancelled_orders', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->cancelled_orders == 'yes') {
                return true;
            }
        });

        Gate::define('cancelled_orders_invoice', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->cancelled_orders_invoice == 'yes') {
                return true;
            }
        });

        Gate::define('membership_package_manage', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->membership_package_manage == 'yes') {
                return true;
            }
        });

        Gate::define('membership_package_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->membership_package_add == 'yes') {
                return true;
            }
        });

        Gate::define('membership_package_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->membership_package_edit == 'yes') {
                return true;
            }
        });

        Gate::define('membership_package_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->membership_package_delete == 'yes') {
                return true;
            }
        });

        Gate::define('free_membership_manage', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->free_membership_manage == 'yes') {
                return true;
            }
        });

        Gate::define('free_membership_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->free_membership_edit == 'yes') {
                return true;
            }
        });

        Gate::define('membership_order_manage', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->membership_order_manage == 'yes') {
                return true;
            }
        });

        Gate::define('membership_order_download', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->membership_order_download == 'yes') {
                return true;
            }
        });

        Gate::define('logged_in_student', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->logged_in_student == 'yes') {
                return true;
            }
        });

        Gate::define('logged_in_student_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->logged_in_student_status == 'yes') {
                return true;
            }
        });


        Gate::define('manage_result', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_result == 'yes') {
                return true;
            }
        });

        Gate::define('manage_result_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_result_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_result_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_result_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_result_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_result_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_result_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_result_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_student_all_test', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_student_all_test == 'yes') {
                return true;
            }
        });

        Gate::define('manage_student_all_test_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_student_all_test_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_student_all_test_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_student_all_test_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_student_all_test_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_student_all_test_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_student_all_test_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_student_all_test_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_board', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_board == 'yes') {
                return true;
            }
        });

        Gate::define('manage_board_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_board_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_board_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_board_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_board_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_board_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_board_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_board_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_school', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_school == 'yes') {
                return true;
            }
        });

        Gate::define('manage_school_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_school_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_school_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_school_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_school_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_school_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_school_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_school_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_grade', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_grade == 'yes') {
                return true;
            }
        });

        Gate::define('manage_grade_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_grade_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_grade_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_grade_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_grade_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_grade_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_grade_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_grade_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_board_grades', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_board_grades == 'yes') {
                return true;
            }
        });

        Gate::define('manage_board_grades_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_board_grades_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_board_grades_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_board_grades_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_board_grades_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_board_grades_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_board_grades_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_board_grades_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_subject_academic', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_subject_academic == 'yes') {
                return true;
            }
        });

        Gate::define('manage_subject_academic_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_subject_academic_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_subject_academic_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_subject_academic_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_subject_academic_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_subject_academic_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_subject_academic_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_subject_academic_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_topic_academic', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_topic_academic == 'yes') {
                return true;
            }
        });

        Gate::define('manage_topic_academic_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_topic_academic_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_topic_academic_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_topic_academic_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_topic_academic_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_topic_academic_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_topic_academic_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_topic_academic_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_level_academic', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_level_academic == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_level_academic_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_level_academic_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_level_academic_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_level_academic_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_level_academic_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_level_academic_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_level_academic_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_level_academic_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_question_academic', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_question_academic == 'yes') {
                return true;
            }
        });

        Gate::define('manage_question_academic_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_question_academic_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_question_academic_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_question_academic_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_question_academic_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_question_academic_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_question_academic_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_question_academic_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_academic', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_academic == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_academic_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_academic_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_academic_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_academic_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_academic_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_academic_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_academic_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_academic_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_package_academic', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_package_academic == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_package_academic_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_package_academic_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_package_academic_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_package_academic_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_package_academic_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_package_academic_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_package_academic_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_package_academic_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_previous_test_package_academic', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_previous_test_package_academic == 'yes') {
                return true;
            }
        });

        Gate::define('manage_previous_test_package_academic_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_previous_test_package_academic_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_previous_test_package_academic_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_previous_test_package_academic_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_previous_test_package_academic_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_previous_test_package_academic_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_previous_test_package_academic_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_previous_test_package_academic_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_university', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_university == 'yes') {
                return true;
            }
        });

        Gate::define('manage_university_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_university_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_university_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_university_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_university_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_university_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_university_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_university_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_college', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_college == 'yes') {
                return true;
            }
        });

        Gate::define('manage_college_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_college_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_college_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_college_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_college_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_college_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_college_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_college_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_course', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_course == 'yes') {
                return true;
            }
        });

        Gate::define('manage_course_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_course_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_course_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_course_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_course_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_course_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_course_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_course_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_semester', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_semester == 'yes') {
                return true;
            }
        });

        Gate::define('manage_semester_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_semester_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_semester_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_semester_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_semester_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_semester_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_semester_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_semester_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_course_semesters', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_course_semesters == 'yes') {
                return true;
            }
        });

        Gate::define('manage_course_semesters_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_course_semesters_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_course_semesters_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_course_semesters_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_course_semesters_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_course_semesters_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_course_semesters_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_course_semesters_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_subject_university', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_subject_university == 'yes') {
                return true;
            }
        });

        Gate::define('manage_subject_university_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_subject_university_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_subject_university_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_subject_university_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_subject_university_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_subject_university_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_subject_university_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_subject_university_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_topic_university', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_topic_university == 'yes') {
                return true;
            }
        });

        Gate::define('manage_topic_university_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_topic_university_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_topic_university_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_topic_university_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_topic_university_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_topic_university_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_topic_university_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_topic_university_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_level_university', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_level_university == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_level_university_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_level_university_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_level_university_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_level_university_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_level_university_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_level_university_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_level_university_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_level_university_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_question_university', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_question_university == 'yes') {
                return true;
            }
        });

        Gate::define('manage_question_university_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_question_university_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_question_university_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_question_university_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_question_university_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_question_university_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_question_university_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_question_university_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_university', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_university == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_university_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_university_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_university_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_university_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_university_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_university_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_university_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_university_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_package_university', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_package_university == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_package_university_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_package_university_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_package_university_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_package_university_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_package_university_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_package_university_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_package_university_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_package_university_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_previous_test_package_university', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_previous_test_package_university == 'yes') {
                return true;
            }
        });

        Gate::define('manage_previous_test_package_university_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_previous_test_package_university_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_previous_test_package_university_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_previous_test_package_university_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_previous_test_package_university_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_previous_test_package_university_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_previous_test_package_university_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_previous_test_package_university_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_competitive_commission', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_competitive_commission == 'yes') {
                return true;
            }
        });

        Gate::define('manage_competitive_commission_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_competitive_commission_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_competitive_commission_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_competitive_commission_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_competitive_commission_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_competitive_commission_delete == 'yes') {
                return true;
            }
        });


        Gate::define('manage_cutoff', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_cutoff == 'yes') {
                return true;
            }
        });

        Gate::define('manage_cutoff_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_cutoff_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_cutoff_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_cutoff_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_cutoff_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_cutoff_delete == 'yes') {
                return true;
            }
        });


        Gate::define('manage_competitive_topic', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_competitive_topic == 'yes') {
                return true;
            }
        });

        Gate::define('manage_competitive_topic_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_competitive_topic_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_competitive_topic_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_competitive_topic_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_competitive_topic_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_competitive_topic_delete == 'yes') {
                return true;
            }
        });


        Gate::define('manage_exam_category', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_exam_category == 'yes') {
                return true;
            }
        });

        Gate::define('manage_exam_category_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_exam_category_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_exam_category_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_exam_category_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_exam_category_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_exam_category_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_exam_category_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_exam_category_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_series', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_series == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_series_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_series_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_series_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_series_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_series_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_series_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_series_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_series_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_level_competitive', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_level_competitive == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_level_competitive_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_level_competitive_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_level_competitive_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_level_competitive_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_level_competitive_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_level_competitive_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_level_competitive_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_level_competitive_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_question_competitive', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_question_competitive == 'yes') {
                return true;
            }
        });

        Gate::define('manage_question_competitive_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_question_competitive_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_question_competitive_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_question_competitive_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_question_competitive_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_question_competitive_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_question_competitive_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_question_competitive_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_competitive_paper_type', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_competitive_paper_type == 'yes') {
                return true;
            }
        });

        Gate::define('manage_competitive_paper_type_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_competitive_paper_type_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_competitive_paper_type_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_competitive_paper_type_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_competitive_paper_type_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_competitive_paper_type_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_competitive', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_competitive == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_competitive_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_competitive_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_competitive_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_competitive_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_competitive_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_competitive_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_competitive_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_competitive_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_series_competitive', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_series_competitive == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_series_competitive_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_series_competitive_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_series_competitive_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_series_competitive_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_series_competitive_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_series_competitive_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_series_competitive_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_series_competitive_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_previous_test_series_competitive', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_previous_test_series_competitive == 'yes') {
                return true;
            }
        });

        Gate::define('manage_previous_test_series_competitive_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_previous_test_series_competitive_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_previous_test_series_competitive_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_previous_test_series_competitive_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_previous_test_series_competitive_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_previous_test_series_competitive_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_previous_test_series_competitive_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_previous_test_series_competitive_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_training_resource', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_training_resource == 'yes') {
                return true;
            }
        });

        Gate::define('manage_training_resource_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_training_resource_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_training_resource_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_training_resource_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_training_resource_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_training_resource_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_training_resource_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_training_resource_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_report', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_report == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_report_generate', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_report_generate == 'yes') {
                return true;
            }
        });

        Gate::define('manage_test_report_download', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_test_report_download == 'yes') {
                return true;
            }
        });

        Gate::define('manage_sale_report', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_sale_report == 'yes') {
                return true;
            }
        });

        Gate::define('manage_sale_report_generate', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_sale_report_generate == 'yes') {
                return true;
            }
        });

        Gate::define('manage_sale_report_download', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_sale_report_download == 'yes') {
                return true;
            }
        });

        Gate::define('manage_teacher_on_call_package', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_teacher_on_call_package == 'yes') {
                return true;
            }
        });

        Gate::define('manage_teacher_on_call_package_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_teacher_on_call_package_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_teacher_on_call_package_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_teacher_on_call_package_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_teacher_on_call_package_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_teacher_on_call_package_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_teacher_on_call', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_teacher_on_call == 'yes') {
                return true;
            }
        });

        Gate::define('manage_teacher_on_call_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_teacher_on_call_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_teacher_on_call_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_teacher_on_call_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_teacher_on_call_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_teacher_on_call_delete == 'yes') {
                return true;
            }
        });

        Gate::define('manage_teacher_on_call_invoice', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_teacher_on_call_invoice == 'yes') {
                return true;
            }
        });

        Gate::define('manage_teacher_on_call_history', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_teacher_on_call_history == 'yes') {
                return true;
            }
        });

        Gate::define('manage_teacher_on_call_history_detail', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_teacher_on_call_history_detail == 'yes') {
                return true;
            }
        });

        Gate::define('manage_teacher_on_call_review', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_teacher_on_call_review == 'yes') {
                return true;
            }
        });

        Gate::define('manage_teacher_on_call_review_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_teacher_on_call_review_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_teacher_on_call_payment', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_teacher_on_call_payment == 'yes') {
                return true;
            }
        });

        Gate::define('manage_teacher_on_call_payment_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_teacher_on_call_payment_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_teacher_on_call_payment_invoice', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_teacher_on_call_payment_invoice == 'yes') {
                return true;
            }
        });

        Gate::define('manage_live_class_package', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_live_class_package == 'yes') {
                return true;
            }
        });
        Gate::define('manage_live_class_package_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_live_class_package_add == 'yes') {
                return true;
            }
        });
        Gate::define('manage_live_class_package_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_live_class_package_edit == 'yes') {
                return true;
            }
        });
        Gate::define('manage_live_class_package_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_live_class_package_delete == 'yes') {
                return true;
            }
        });



        Gate::define('manage_live_class_schedule', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_live_class_schedule == 'yes') {
                return true;
            }
        });

        Gate::define('manage_live_class_schedule_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_live_class_schedule_add == 'yes') {
                return true;
            }
        });

        Gate::define('manage_live_class_schedule_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_live_class_schedule_edit == 'yes') {
                return true;
            }
        });
        Gate::define('manage_live_class_schedule_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_live_class_schedule_delete == 'yes') {
                return true;
            }
        });
        
        Gate::define('manage_live_class_history', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_live_class_history == 'yes') {
                return true;
            }
        });
        
        
        Gate::define('manage_live_class_reviews', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_live_class_reviews == 'yes') {
                return true;
            }
        });
        
        Gate::define('manage_live_class_reviews_status', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_live_class_reviews_status == 'yes') {
                return true;
            }
        });

        Gate::define('manage_live_class_payment', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_live_class_payment == 'yes') {
                return true;
            }
        });



        Gate::define('manage_interview_package', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_interview_package == 'yes') {
                return true;
            }
        });
        Gate::define('manage_interview_package_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_interview_package_add == 'yes') {
                return true;
            }
        });
        Gate::define('manage_interview_package_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_interview_package_edit == 'yes') {
                return true;
            }
        });
        Gate::define('manage_interview_package_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_interview_package_delete == 'yes') {
                return true;
            }
        });


        Gate::define('manage_interview_schedule', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_interview_package == 'yes') {
                return true;
            }
        });

        Gate::define('manage_interview_schedule_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_interview_schedule_add == 'yes') {
                return true;
            }
        });
        Gate::define('manage_interview_schedule_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_interview_schedule_edit == 'yes') {
                return true;
            }
        });
        Gate::define('manage_interview_schedule_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_interview_schedule_delete == 'yes') {
                return true;
            }
        });


        Gate::define('manage_interview_history', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_interview_history == 'yes') {
                return true;
            }
        });
        
        Gate::define('manage_interview_history_add_review', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_interview_history_add_review == 'yes') {
                return true;
            }
        });

        Gate::define('manage_interview_payment', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_interview_package == 'yes') {
                return true;
            }
        });

        Gate::define('manage_referral', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_referral == 'yes') {
                return true;
            }
        });

        Gate::define('manage_referral_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_referral_add == 'yes') {
                return true;
            }
        });
        
        Gate::define('manage_referral_content', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_referral_content == 'yes') {
                return true;
            }
        });
        
        Gate::define('manage_referral_content_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_referral_content_edit == 'yes') {
                return true;
            }
        });

        Gate::define('manage_user_earning', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_user_earning == 'yes') {
                return true;
            }
        });

        Gate::define('manage_user_earning_view', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_user_earning_view == 'yes') {
                return true;
            }
        });
        
         Gate::define('manage_quiz', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_quiz == 'yes') {
                return true;
            }
        });

        Gate::define('manage_quiz_add', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_quiz_add == 'yes') {
                return true;
            }
        });
        
        Gate::define('manage_quiz_edit', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_quiz_edit == 'yes') {
                return true;
            }
        });
        
        Gate::define('manage_quiz_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_quiz_delete == 'yes') {
                return true;
            }
        });
        
         Gate::define('manage_quiz_result', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_quiz_result == 'yes') {
                return true;
            }
        });
        
        Gate::define('manage_quiz_result_delete', function ($user) {
            if ($user->isAdmin == 'yes' || json_decode($user->permission)->manage_quiz_result_delete == 'yes') {
                return true;
            }
        });

        Gate::define('role_type_academic', function ($user) {
            if ($user->isAdmin == 'yes' || $user->user_type_academic()->exists()) {
                return true;
            }
        });

        Gate::define('role_type_university', function ($user) {
            if ($user->isAdmin == 'yes' || $user->user_type_university()->exists()) {
                return true;
            }
        });

        Gate::define('role_type_competitive', function ($user) {
            if ($user->isAdmin == 'yes' || $user->user_type_competitive()->exists()) {
                return true;
            }
        });

        Gate::define('role_type_all', function ($user) {
            if ($user->isAdmin == 'yes' || $user->user_type_academic()->exists() && $user->user_type_university()->exists() && $user->user_type_competitive()->exists()) {
                return true;
            }
        });

        // Teacher Panel
        Gate::define('question_creation', function ($user) {
            if ($user->question_creation == 'yes') {
                return true;
            }
        });

        Gate::define('test_paper_check', function ($user) {
            if ($user->test_paper_check == 'yes') {
                return true;
            }
        });

        Gate::define('teacher_on_call', function ($user) {
            if ($user->teacher_on_call == 'yes') {
                return true;
            }
        });
        Gate::define('live_class', function ($user) {
            if ($user->live_class == 'yes') {
                return true;
            }
        });
        Gate::define('interview', function ($user) {
            if ($user->interview == 'yes') {
                return true;
            }
        });

        /* ================= SUPPORT ================= */

        // Contact Reason
        Gate::define(
            'manage_contact_reason',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_contact_reason ?? 'no') === 'yes'
        );
        Gate::define(
            'manage_contact_reason_add',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_contact_reason_add ?? 'no') === 'yes'
        );
        Gate::define(
            'manage_contact_reason_edit',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_contact_reason_edit ?? 'no') === 'yes'
        );
        Gate::define(
            'manage_contact_reason_status',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_contact_reason_status ?? 'no') === 'yes'
        );
        Gate::define(
            'manage_contact_reason_delete',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_contact_reason_delete ?? 'no') === 'yes'
        );

        // Support Topic
        Gate::define(
            'manage_support_topic',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_support_topic ?? 'no') === 'yes'
        );
        Gate::define(
            'manage_support_topic_add',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_support_topic_add ?? 'no') === 'yes'
        );
        Gate::define(
            'manage_support_topic_edit',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_support_topic_edit ?? 'no') === 'yes'
        );
        Gate::define(
            'manage_support_topic_status',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_support_topic_status ?? 'no') === 'yes'
        );
        Gate::define(
            'manage_support_topic_delete',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_support_topic_delete ?? 'no') === 'yes'
        );

        // Ticket Priority
        Gate::define(
            'manage_ticket_priority',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_ticket_priority ?? 'no') === 'yes'
        );
        Gate::define(
            'manage_ticket_priority_add',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_ticket_priority_add ?? 'no') === 'yes'
        );
        Gate::define(
            'manage_ticket_priority_edit',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_ticket_priority_edit ?? 'no') === 'yes'
        );
        Gate::define(
            'manage_ticket_priority_status',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_ticket_priority_status ?? 'no') === 'yes'
        );
        Gate::define(
            'manage_ticket_priority_delete',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_ticket_priority_delete ?? 'no') === 'yes'
        );

        // Support Manager
        Gate::define(
            'manage_support_manager',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_support_manager ?? 'no') === 'yes'
        );
        Gate::define(
            'manage_support_manager_add',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_support_manager_add ?? 'no') === 'yes'
        );
        Gate::define(
            'manage_support_manager_edit',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_support_manager_edit ?? 'no') === 'yes'
        );
        Gate::define(
            'manage_support_manager_status',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_support_manager_status ?? 'no') === 'yes'
        );
        Gate::define(
            'manage_support_manager_delete',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_support_manager_delete ?? 'no') === 'yes'
        );

        // Support Executive
        Gate::define(
            'manage_support_executive',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_support_executive ?? 'no') === 'yes'
        );
        Gate::define(
            'manage_support_executive_add',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_support_executive_add ?? 'no') === 'yes'
        );
        Gate::define(
            'manage_support_executive_edit',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_support_executive_edit ?? 'no') === 'yes'
        );
        Gate::define(
            'manage_support_executive_status',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_support_executive_status ?? 'no') === 'yes'
        );
        Gate::define(
            'manage_support_executive_delete',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_support_executive_delete ?? 'no') === 'yes'
        );

        // Ticket Status
        Gate::define(
            'manage_ticket_status',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_ticket_status ?? 'no') === 'yes'
        );
        Gate::define(
            'manage_ticket_status_add',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_ticket_status_add ?? 'no') === 'yes'
        );
        Gate::define(
            'manage_ticket_status_edit',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_ticket_status_edit ?? 'no') === 'yes'
        );
        Gate::define(
            'manage_ticket_status_status',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_ticket_status_status ?? 'no') === 'yes'
        );
        Gate::define(
            'manage_ticket_status_delete',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_ticket_statusr_delete ?? 'no') === 'yes'
        );

        // Support Tickets (SPECIAL)
        Gate::define(
            'manage_support_ticket_student',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_support_ticket_student ?? 'no') === 'yes'
        );
        Gate::define(
            'manage_support_ticket_student_add',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_support_ticket_student_add ?? 'no') === 'yes'
        );
        Gate::define(
            'manage_support_ticket_student_chat',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_support_ticket_student_chat ?? 'no') === 'yes'
        );

        Gate::define(
            'manage_support_ticket_student_status',
            fn($user) =>
            $user->isAdmin == 'yes'
            || (json_decode($user->permission)->manage_support_ticket_student_status ?? 'no') === 'yes'
        );

        Gate::define(
            'manage_support_ticket_student_assign',
            fn($user) =>
            $user->isAdmin == 'yes'
            || (json_decode($user->permission)->manage_support_ticket_student_assign ?? 'no') === 'yes'
        );

        Gate::define(
            'manage_support_ticket_teacher',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_support_ticket_teacher ?? 'no') === 'yes'
        );
        Gate::define(
            'manage_support_ticket_teacher_add',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_support_ticket_teacher_add ?? 'no') === 'yes'
        );
        Gate::define(
            'manage_support_ticket_teacher_chat',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_support_ticket_teacher_chat ?? 'no') === 'yes'
        );

        Gate::define(
            'manage_support_ticket_teacher_status',
            fn($user) =>
            $user->isAdmin == 'yes'
            || (json_decode($user->permission)->manage_support_ticket_teacher_status ?? 'no') === 'yes'
        );

        Gate::define(
            'manage_support_ticket_teacher_assign',
            fn($user) =>
            $user->isAdmin == 'yes'
            || (json_decode($user->permission)->manage_support_ticket_teacher_assign ?? 'no') === 'yes'
        );


        Gate::define(
            'manage_job_openings',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_job_openings ?? 'no') === 'yes'
        );
        Gate::define(
            'manage_job_openings_add',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_job_openings_add ?? 'no') === 'yes'
        );
        Gate::define(
            'manage_job_openings_edit',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->manage_job_openings_edit ?? 'no') === 'yes'
        );

        Gate::define(
            'manage_job_openings_status',
            fn($user) =>
            $user->isAdmin == 'yes'
            || (json_decode($user->permission)->manage_job_openings_status ?? 'no') === 'yes'
        );

        Gate::define(
            'manage_job_openings_delete',
            fn($user) =>
            $user->isAdmin == 'yes'
            || (json_decode($user->permission)->manage_job_openings_delete ?? 'no') === 'yes'
        );

        Gate::define(
            'career_enquiries',
            fn($user) =>
            $user->isAdmin == 'yes' || (json_decode($user->permission)->career_enquiries ?? 'no') === 'yes'
        );

        Gate::define(
            'career_enquiries_status',
            fn($user) =>
            $user->isAdmin == 'yes'
            || (json_decode($user->permission)->career_enquiries_status ?? 'no') === 'yes'
        );

        Gate::define(
            'career_enquiries_delete',
            fn($user) =>
            $user->isAdmin == 'yes'
            || (json_decode($user->permission)->career_enquiries_delete ?? 'no') === 'yes'
        );

    }
}
