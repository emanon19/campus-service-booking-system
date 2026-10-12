<?php

declare(strict_types=1);

use App\Controllers\AuditLogController;
use App\Controllers\AuthController;
use App\Controllers\AvailabilityController;
use App\Controllers\BookingApprovalController;
use App\Controllers\BookingController;
use App\Controllers\DashboardController;
use App\Controllers\LocationController;
use App\Controllers\NotificationController;
use App\Controllers\PolicyController;
use App\Controllers\ResourceController;
use App\Controllers\ResourceTypeController;
use App\Controllers\RoleController;
use App\Controllers\TimeSlotController;
use App\Controllers\UserController;
use App\Controllers\ViewController;
use App\Core\Application;
use App\Core\ExceptionHandler;
use App\Core\Request;
use App\Core\Router;
use App\Events\BookingApproved;
use App\Events\BookingCancelled;
use App\Events\BookingCreated;
use App\Events\BookingRejected;
use App\Events\BookingUpdated;
use App\Events\EventDispatcher;
use App\Events\ResourceActivated;
use App\Events\ResourceCreated;
use App\Events\ResourceDeactivated;
use App\Events\ResourceDeleted;
use App\Events\ResourceUpdated;
use App\Events\UserCreated;
use App\Events\UserUpdated;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\AdminMiddleware;
use App\Observers\AuditLogObserver;
use App\Observers\BookingObserver;
use App\Observers\EmailObserver;
use App\Observers\NotificationObserver;
use App\Policies\AdminPolicy;
use App\Policies\ApprovalPolicy;
use App\Policies\BookingLimitPolicy;
use App\Policies\BookingPolicy;
use App\Policies\LocationPolicy;
use App\Policies\NotificationPolicy;
use App\Policies\PolicyEngine;
use App\Policies\ResourcePolicy;
use App\Policies\ResourceTypePolicy;
use App\Policies\TimeSlotPolicy;
use App\Policies\UserPolicy;
use App\Repositories\AuditLogRepository;
use App\Repositories\AvailabilityRepository;
use App\Repositories\BookingApprovalRepository;
use App\Repositories\BookingRepository;
use App\Repositories\BookingStatusHistoryRepository;
use App\Repositories\DashboardRepository;
use App\Repositories\LocationRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\PermissionRepository;
use App\Repositories\PolicyRepository;
use App\Repositories\ResourceRepository;
use App\Repositories\ResourceSupervisorRepository;
use App\Repositories\ResourceTypeRepository;
use App\Repositories\RoleRepository;
use App\Repositories\TimeSlotRepository;
use App\Repositories\UserRepository;
use App\Security\PasswordHasher;
use App\Services\AuthService;
use App\Services\AuthorizationService;
use App\Services\AvailabilityService;
use App\Services\AuditLogService;
use App\Services\BookingApprovalService;
use App\Services\BookingService;
use App\Services\DashboardService;
use App\Services\EmailTemplateRenderer;
use App\Services\LocationService;
use App\Services\MailerFactory;
use App\Services\NotificationService;
use App\Services\PolicyService;
use App\Services\ResourceService;
use App\Services\ResourceTypeService;
use App\Services\RoleService;
use App\Services\TimeSlotService;
use App\Services\UserService;
use App\Support\Config;
use App\Support\Transaction;
use App\Validators\ApprovalValidator;
use App\Validators\AuthValidator;
use App\Validators\AvailabilityValidator;
use App\Validators\BookingValidator;
use App\Validators\LocationValidator;
use App\Validators\NotificationValidator;
use App\Validators\PolicyValidator;
use App\Validators\ResourceTypeValidator;
use App\Validators\ResourceValidator;
use App\Validators\TimeSlotValidator;
use App\Validators\UserValidator;

use App\Events\PolicyActivated;
use App\Events\PolicyCreated;
use App\Events\PolicyDeactivated;
use App\Events\PolicyDeleted;
use App\Events\PolicyUpdated;

use App\Controllers\ReportController;
use App\Policies\ReportPolicy;
use App\Repositories\ReportRepository;
use App\Services\ReportService;

use App\Services\ExcelReportExporter;
use App\Services\ExportService;
use App\Services\PdfReportExporter;
use App\Services\ReportExporterFactory;
use App\Support\ExportStorage;

require dirname(__DIR__) . '/vendor/autoload.php';

$app = Application::getInstance();
$app->boot();

$exceptionHandler = new ExceptionHandler();
$exceptionHandler->register();

$request = new Request();
$router = new Router();
$viewController = new ViewController();

$eventDispatcher = new EventDispatcher();

$roleRepository = new RoleRepository();
$permissionRepository = new PermissionRepository();

$authorizationService = new AuthorizationService(
    $roleRepository,
    $permissionRepository
);

$userRepository = new UserRepository();
$passwordHasher = new PasswordHasher();

$mailer = MailerFactory::create(
    Config::array('mail')
);

$emailObserver = new EmailObserver(
    $userRepository,
    $mailer,
    new EmailTemplateRenderer()
);

$authService = new AuthService(
    $userRepository,
    $passwordHasher
);

$authValidator = new AuthValidator();

$authController = new AuthController(
    $request,
    $authService,
    $authValidator
);

$authMiddleware = new AuthMiddleware($authService);
$csrfMiddleware = new CsrfMiddleware();
$adminMiddleware = new AdminMiddleware($authorizationService);

$policyEngine = new PolicyEngine();

/*
|--------------------------------------------------------------------------
| Audit logging
|--------------------------------------------------------------------------
*/

$auditLogRepository = new AuditLogRepository();

$auditLogService = new AuditLogService(
    $auditLogRepository
);

$auditLogController = new AuditLogController(
    $request,
    $auditLogService,
    $authorizationService
);

$auditLogObserver = new AuditLogObserver(
    $auditLogService
);

$eventDispatcher->listen(BookingCreated::class, $auditLogObserver);
$eventDispatcher->listen(BookingUpdated::class, $auditLogObserver);
$eventDispatcher->listen(BookingCancelled::class, $auditLogObserver);
$eventDispatcher->listen(BookingApproved::class, $auditLogObserver);
$eventDispatcher->listen(BookingRejected::class, $auditLogObserver);
$eventDispatcher->listen(ResourceCreated::class, $auditLogObserver);
$eventDispatcher->listen(ResourceUpdated::class, $auditLogObserver);
$eventDispatcher->listen(ResourceActivated::class, $auditLogObserver);
$eventDispatcher->listen(ResourceDeactivated::class, $auditLogObserver);
$eventDispatcher->listen(ResourceDeleted::class, $auditLogObserver);
$eventDispatcher->listen(UserCreated::class, $auditLogObserver);
$eventDispatcher->listen(UserUpdated::class, $auditLogObserver);

$eventDispatcher->listen(PolicyCreated::class, $auditLogObserver);
$eventDispatcher->listen(PolicyUpdated::class, $auditLogObserver);
$eventDispatcher->listen(PolicyActivated::class, $auditLogObserver);
$eventDispatcher->listen(PolicyDeactivated::class, $auditLogObserver);
$eventDispatcher->listen(PolicyDeleted::class, $auditLogObserver);

/*
|--------------------------------------------------------------------------
| Resource types
|--------------------------------------------------------------------------
*/

$resourceTypeRepository = new ResourceTypeRepository();
$resourceTypeValidator = new ResourceTypeValidator();

$resourceTypePolicy = new ResourceTypePolicy(
    $authorizationService
);

$resourceTypeService = new ResourceTypeService(
    $resourceTypeRepository,
    $resourceTypeValidator,
    $resourceTypePolicy,
    $policyEngine,
    $authorizationService
);

$resourceTypeController = new ResourceTypeController(
    $request,
    $resourceTypeService
);

/*
|--------------------------------------------------------------------------
| Locations
|--------------------------------------------------------------------------
*/

$locationRepository = new LocationRepository();
$locationValidator = new LocationValidator();

$locationPolicy = new LocationPolicy(
    $authorizationService
);

$locationService = new LocationService(
    $locationRepository,
    $locationValidator,
    $locationPolicy,
    $policyEngine,
    $authorizationService
);

$locationController = new LocationController(
    $request,
    $locationService
);

/*
|--------------------------------------------------------------------------
| Resources
|--------------------------------------------------------------------------
*/

$resourceRepository = new ResourceRepository();
$resourceValidator = new ResourceValidator();

$resourcePolicy = new ResourcePolicy(
    $authorizationService,
    $resourceRepository
);

$resourceService = new ResourceService(
    $resourceRepository,
    $resourceValidator,
    $resourcePolicy,
    $policyEngine,
    new Transaction(),
    $eventDispatcher
);

$resourceController = new ResourceController(
    $request,
    $resourceService
);

/*
|--------------------------------------------------------------------------
| Time slots
|--------------------------------------------------------------------------
*/

$timeSlotRepository = new TimeSlotRepository();
$timeSlotValidator = new TimeSlotValidator();

$timeSlotPolicy = new TimeSlotPolicy(
    $authorizationService
);

$timeSlotService = new TimeSlotService(
    $timeSlotRepository,
    $timeSlotValidator,
    $policyEngine,
    $timeSlotPolicy
);

$timeSlotController = new TimeSlotController(
    $request,
    $timeSlotService
);

/*
|--------------------------------------------------------------------------
| Availability
|--------------------------------------------------------------------------
*/

$availabilityRepository = new AvailabilityRepository();
$availabilityValidator = new AvailabilityValidator();

$availabilityService = new AvailabilityService(
    $availabilityRepository,
    $resourceRepository,
    $timeSlotRepository,
    $availabilityValidator
);

$availabilityController = new AvailabilityController(
    $request,
    $availabilityService
);

/*
|--------------------------------------------------------------------------
| Users and roles
|--------------------------------------------------------------------------
*/

$userValidator = new UserValidator();

$userPolicy = new UserPolicy(
    $authorizationService
);

$userService = new UserService(
    $userRepository,
    $userValidator,
    $policyEngine,
    $userPolicy,
    new Transaction(),
    $passwordHasher,
    $roleRepository,
    $eventDispatcher
);

$userController = new UserController(
    $request,
    $userService
);

$roleService = new RoleService(
    $roleRepository,
    $authorizationService
);

$roleController = new RoleController(
    $request,
    $roleService
);

/*
|--------------------------------------------------------------------------
| Bookings and approvals
|--------------------------------------------------------------------------
*/

$bookingRepository = new BookingRepository();
$bookingApprovalRepository = new BookingApprovalRepository();
$bookingStatusHistoryRepository = new BookingStatusHistoryRepository();

$policyRepository = new PolicyRepository();

$bookingLimitPolicy = new BookingLimitPolicy(
    $policyRepository,
    $bookingRepository
);

$bookingPolicy = new BookingPolicy(
    $authorizationService,
    $bookingLimitPolicy
);

$bookingValidator = new BookingValidator();

$bookingObserver = new BookingObserver();

$notificationRepository = new NotificationRepository();
$notificationValidator = new NotificationValidator();

$notificationPolicy = new NotificationPolicy(
    $authorizationService
);

$notificationService = new NotificationService(
    $notificationRepository,
    $notificationValidator,
    $policyEngine,
    $notificationPolicy
);

$notificationController = new NotificationController(
    $request,
    $notificationService
);

$resourceSupervisorRepository = new ResourceSupervisorRepository();

$notificationObserver = new NotificationObserver(
    $notificationService,
    $notificationRepository,
    $resourceRepository,
    $resourceTypeRepository,
    $resourceSupervisorRepository
);

$eventDispatcher->listen(BookingCreated::class, $emailObserver);
$eventDispatcher->listen(BookingApproved::class, $emailObserver);
$eventDispatcher->listen(BookingRejected::class, $emailObserver);
$eventDispatcher->listen(BookingCancelled::class, $emailObserver);

$eventDispatcher->listen(BookingCreated::class, $notificationObserver);
$eventDispatcher->listen(BookingApproved::class, $notificationObserver);
$eventDispatcher->listen(BookingRejected::class, $notificationObserver);
$eventDispatcher->listen(BookingCancelled::class, $notificationObserver);

$eventDispatcher->listen(BookingCreated::class, $bookingObserver);
$eventDispatcher->listen(BookingUpdated::class, $bookingObserver);
$eventDispatcher->listen(BookingCancelled::class, $bookingObserver);

$bookingService = new BookingService(
    $bookingRepository,
    $resourceRepository,
    $resourceTypeRepository,
    $timeSlotRepository,
    $bookingValidator,
    $policyEngine,
    $bookingPolicy,
    new Transaction(),
    $bookingApprovalRepository,
    $resourceSupervisorRepository,
    $eventDispatcher
);

$bookingController = new BookingController(
    $request,
    $bookingService
);

$approvalValidator = new ApprovalValidator();

$approvalPolicy = new ApprovalPolicy(
    $authorizationService
);

$bookingApprovalService = new BookingApprovalService(
    $bookingRepository,
    $bookingApprovalRepository,
    $bookingStatusHistoryRepository,
    $approvalValidator,
    $policyEngine,
    $approvalPolicy,
    new Transaction(),
    $eventDispatcher
);

$bookingApprovalController = new BookingApprovalController(
    $request,
    $bookingApprovalService
);

/*
|--------------------------------------------------------------------------
| Policies
|--------------------------------------------------------------------------
*/

$policyRepository = new PolicyRepository();
$policyValidator = new PolicyValidator();

$adminPolicy = new AdminPolicy(
    $authorizationService
);

$policyService = new PolicyService(
    $policyRepository,
    $policyValidator,
    $policyEngine,
    $adminPolicy,
    new Transaction(),
    $eventDispatcher
);

$policyController = new PolicyController(
    $request,
    $policyService
);

/*
|--------------------------------------------------------------------------
| Dashboard
|--------------------------------------------------------------------------
*/

$dashboardRepository = new DashboardRepository();

$dashboardService = new DashboardService(
    $dashboardRepository,
    $notificationRepository,
    $authorizationService
);

$dashboardController = new DashboardController(
    $request,
    $dashboardService
);

/*
|--------------------------------------------------------------------------
| Reports
|--------------------------------------------------------------------------
*/

$reportRepository = new ReportRepository();
$reportService = new ReportService($reportRepository);
$reportPolicy = new ReportPolicy($authorizationService);

$exportStorage = new ExportStorage(
    dirname(__DIR__) . '/storage/exports'
);

$reportExporterFactory = new ReportExporterFactory([
    new ExcelReportExporter(),
    new PdfReportExporter(),
]);

$exportService = new ExportService(
    $reportService,
    $reportExporterFactory,
    $exportStorage
);

$reportController = new ReportController(
    $request,
    $reportService,
    $reportPolicy,
    exportService: $exportService
);

/*
|--------------------------------------------------------------------------
| Routes
|--------------------------------------------------------------------------
*/

$registerWebRoutes = require dirname(__DIR__) . '/routes/web.php';

$registerWebRoutes(
    $router,
    $viewController,
    $dashboardController,
    $authMiddleware,
    $csrfMiddleware,
    $adminMiddleware
);

$registerApiRoutes = require dirname(__DIR__) . '/routes/api.php';

$registerApiRoutes(
    $router,
    $authController,
    $resourceTypeController,
    $locationController,
    $resourceController,
    $timeSlotController,
    $policyController,
    $availabilityController,
    $bookingController,
    $bookingApprovalController,
    $notificationController,
    $auditLogController,
    $dashboardController,
    $userController,
    $roleController,
    $authMiddleware,
    $csrfMiddleware,
    $reportController,
    $authorizationService
);

$response = $router->dispatch($request);
$response->send();