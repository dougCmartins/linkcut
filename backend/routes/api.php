<?php

declare(strict_types=1);
use Database\Seeders\DemoAccounts;
use Illuminate\Support\Facades\Route;

// Each domain owns its routes. They get the /api prefix from bootstrap/app.php.
require base_path('src/Domain/Identity/Routes/api.php');
require base_path('src/Domain/Orchestrator/SignIn/Routes/api.php');
require base_path('src/Domain/Orchestrator/Onboarding/Routes/api.php');
require base_path('src/Domain/Tenant/Routes/api.php');
require base_path('src/Domain/Settings/Routes/api.php');
require base_path('src/Domain/Orchestrator/PublicBrand/Routes/api.php');
require base_path('src/Domain/Finance/Routes/api.php');
require base_path('src/Domain/Orchestrator/StaffAgenda/Routes/api.php');
require base_path('src/Domain/Orchestrator/AgendaGrid/Routes/api.php');
require base_path('src/Domain/Orchestrator/PublicBooking/Routes/api.php');
require base_path('src/Domain/Orchestrator/CompleteAppointment/Routes/api.php');
require base_path('src/Domain/Orchestrator/CancelAppointment/Routes/api.php');
require base_path('src/Domain/Orchestrator/CreateAppointment/Routes/api.php');
require base_path('src/Domain/Orchestrator/AppointmentSeries/Routes/api.php');
require base_path('src/Domain/Orchestrator/AnswerBookingRequest/Routes/api.php');
require base_path('src/Domain/Notification/Routes/api.php');
require base_path('src/Domain/Client/Routes/api.php');
require base_path('src/Domain/Orchestrator/ClientAppointments/Routes/api.php');
require base_path('src/Domain/Orchestrator/ClientAccount/Routes/api.php');
require base_path('src/Domain/Orchestrator/BarbershopAccount/Routes/api.php');
require base_path('src/Domain/Orchestrator/Review/Routes/api.php');
require base_path('src/Domain/Orchestrator/HistoryReport/Routes/api.php');
require base_path('src/Domain/Orchestrator/CommissionReport/Routes/api.php');
require base_path('src/Domain/Orchestrator/BrandReport/Routes/api.php');
require base_path('src/Domain/Orchestrator/Catalog/Routes/api.php');
require base_path('src/Domain/Orchestrator/Organization/Routes/api.php');
require base_path('src/Domain/Orchestrator/OwnershipTransfer/Routes/api.php');
require base_path('src/Domain/Orchestrator/StaffInvite/Routes/api.php');
require base_path('src/Domain/Orchestrator/StaffPhoto/Routes/api.php');
require base_path('src/Domain/Orchestrator/StaffSchedule/Routes/api.php');
require base_path('src/Domain/Orchestrator/ServiceStaff/Routes/api.php');
require base_path('src/Domain/Orchestrator/StaffMove/Routes/api.php');
require base_path('src/Domain/Orchestrator/Cashier/Routes/api.php');
require base_path('src/Domain/Orchestrator/Tab/Routes/api.php');
// Keep last: public/{slug} captures any public/<word>.
require base_path('src/Domain/Orchestrator/PublicPage/Routes/api.php');

// Development only: the seed's test accounts for the sign-in page (known passwords, never outside local/testing).
if (app()->environment(['local', 'testing'])) {
    Route::get('dev/demo-accounts', fn () => DemoAccounts::forSignIn())
        ->middleware('throttle:public');
}
