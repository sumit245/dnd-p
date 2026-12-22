<?php
require __DIR__ . '/../../includes/config.php';
cms_try_render('/services/iot-embedded/');

$page['title']       = 'IoT Platform & Embedded Software Development';
$page['description'] = 'Build IoT platforms, embedded firmware and device-to-cloud systems for industrial, agricultural and consumer products in India.';
$page['canonical']   = SITE_URL . '/services/iot-embedded/';
$page['og_title']    = 'IoT & Embedded Software Development | Dashandots Technology';
$page['og_desc']     = $page['description'];
$page['keywords']    = 'IoT development company India, embedded software development India, IoT platform development, firmware development services, industrial IoT solutions India';
$page['active_nav']  = 'services';
$serviceFaqs = require __DIR__ . '/../../includes/service-faqs.php';
$faqs = $serviceFaqs['iot-embedded'] ?? [];
$faqSchema = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(static fn(array $faq): array => ['@type' => 'Question', 'name' => $faq['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['a']]], $faqs)];
$page['jsonld'][] = '<script type="application/ld+json">' . json_encode($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';


require_once __DIR__ . '/../../includes/service-schema.php';
$serviceSchema = service_schema([
  'slug'        => 'iot-embedded',
  'name'        => 'IoT and Embedded Software Development',
  'serviceType' => [
    'IoT platform development',
    'Embedded firmware development',
    'Device-to-cloud connectivity',
    'Industrial IoT monitoring solutions',
  ],
  'description' => $page['description'],
  'catalogName' => 'IoT and embedded services',
  'offers'      => [
    'Embedded firmware for ESP32, STM32 and custom PCBs',
    'IoT cloud platform with telemetry, rules and OTA updates',
    'Industrial equipment and energy monitoring dashboards',
    'Cold chain and fleet telemetry systems',
    'BLE companion mobile apps',
  ],
]);

require_once __DIR__ . '/../../includes/schema-breadcrumb.php';
$page['jsonld'][] = service_schema_jsonld($serviceSchema);
$page['jsonld'][] = breadcrumb_schema_jsonld(breadcrumb_schema([
  ['name' => 'Services', 'url' => '/#services'],
  ['name' => 'IoT & Embedded', 'url' => '/services/iot-embedded/'],
]));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/../../includes/head.php'; ?>
</head>
<body>
<?php require __DIR__ . '/../../includes/header.php'; ?>

<main id="main-content">
  <div class="svc-page">

    <!-- HERO -->
    <div class="svc-hero">
      <p class="page-label">Services &rsaquo; IoT &amp; Embedded</p>
      <h1>IoT and embedded software development</h1>
      <p class="lead">Internet of Things (IoT) systems connect physical devices to software for monitoring and control. Dashandots scopes device firmware, connectivity, cloud services and dashboards together, based on the hardware, power budget and operating environment.</p>
      <div class="hero-actions">
        <a href="<?= BASE_PATH ?>/#ai-brief" class="btn btn-primary" data-track="cta" data-cta-location="iot-hero">Scope Your IoT Product</a>
        <a href="<?= BASE_PATH ?>/#contact" class="btn btn-outline" data-track="cta" data-cta-location="iot-hero">Talk to Our Team</a>
      </div>
    </div>

    <!-- WHY US -->
    <h2>End-to-end IoT development: one team, every layer</h2>
    <p class="svc-body-text">A connected product needs agreement between the device, cloud and application layers. We define message formats, connection behaviour, permissions and error handling across those layers. Prototype with actual hardware to check assumptions about power, signal quality and sensor data before expanding the deployment.</p>

    <div class="svc-feature-grid">
      <div class="svc-feature-card">
        <h3>Firmware &amp; Embedded C/C++</h3>
        <p>Firmware for ESP32, STM32, Arduino, Raspberry Pi and custom boards. Define memory, timing and power constraints, then test normal operation, recovery and long-running behaviour on the target hardware.</p>
      </div>
      <div class="svc-feature-card">
        <h3>Device-Cloud Connectivity</h3>
        <p>MQTT, CoAP, HTTP/2, and WebSockets over WiFi, LTE, LoRaWAN, and BLE; we choose the right protocol for your power budget, bandwidth, and latency requirements.</p>
      </div>
      <div class="svc-feature-card">
        <h3>IoT Cloud Platform</h3>
        <p>Device registry, telemetry ingestion, rule engine, command dispatch, OTA update management, and a REST API for your application layer: all on AWS IoT or Azure IoT, or a custom open-source stack.</p>
      </div>
      <div class="svc-feature-card">
        <h3>Real-Time Dashboards</h3>
        <p>Live device monitoring with time-series charts, threshold alerts, geofencing, fleet maps, and historical data export: accessible from web and mobile.</p>
      </div>
      <div class="svc-feature-card">
        <h3>Over-the-Air (OTA) Firmware Updates</h3>
        <p>Rollout updates to thousands of devices in the field without a service visit. Staged rollouts, rollback capability, and update success tracking included.</p>
      </div>
      <div class="svc-feature-card">
        <h3>Security from Day One</h3>
        <p>TLS/mTLS for all device communications, unique device certificates, encrypted storage on-chip, and cloud-side anomaly detection for compromised devices.</p>
      </div>
    </div>

    <h2>What information is needed to scope an IoT project?</h2>
    <p>Share the device model, sensor readings, communication interfaces, power source, deployment conditions and expected fleet size. Decide what should happen when connectivity fails: which readings are stored, when they are sent again and how operators see a fault. A <a href="<?= BASE_PATH ?>/services/data-analytics/">monitoring dashboard</a> should distinguish live readings from delayed or missing data.</p>

    <!-- SOLUTIONS -->
    <h2>IoT solutions we build</h2>
    <ul class="svc-includes">
      <li>Industrial equipment monitoring &amp; predictive maintenance</li>
      <li>Cold chain &amp; temperature monitoring systems</li>
      <li>Smart energy metering &amp; power monitoring</li>
      <li>GPS tracking devices &amp; fleet telemetry platforms</li>
      <li>Agricultural IoT (soil sensors, irrigation automation, weather stations)</li>
      <li>Smart building &amp; facility management systems</li>
      <li>Water quality &amp; environmental monitoring</li>
      <li>Healthcare device connectivity (patient monitoring, asset tracking)</li>
      <li>Consumer IoT product firmware (wearables, smart home)</li>
      <li>Custom BLE device apps (iOS &amp; Android)</li>
      <li>LoRaWAN network setup &amp; gateway management</li>
      <li>Device provisioning &amp; zero-touch onboarding systems</li>
    </ul>

    <div class="svc-cta-strip">
      <p class="page-label">From prototype to fleet</p>
      <h2>Most IoT enquiries start with one device and one dashboard.</h2>
      <p>Tell us what your hardware measures and who needs to see it. We will scope the firmware, connectivity, and cloud layer as one first phase: no vendor lock-in.</p>
      <div class="hero-actions" style="justify-content:center; margin-top:24px">
        <a href="<?= BASE_PATH ?>/#ai-brief" class="btn btn-primary" data-track="cta" data-cta-location="iot-mid">Brief Us on Your Device</a>
        <a href="<?= BASE_PATH ?>/portfolio" class="btn btn-outline" data-track="cta" data-cta-location="iot-mid">See our work</a>
      </div>
    </div>

    <!-- EMBEDDED -->
    <h2>Embedded software &amp; hardware-adjacent work</h2>
    <p class="svc-body-text">Beyond IoT platforms, we take on embedded software projects where the software has to live close to hardware: real-time constraints, low power budgets, and hardware-specific peripherals.</p>
    <ul class="svc-includes">
      <li>RTOS-based firmware (FreeRTOS, Zephyr)</li>
      <li>Bootloader development &amp; secure boot</li>
      <li>Device driver development for custom peripherals</li>
      <li>Communication protocol implementation (Modbus, CANbus, RS-485)</li>
      <li>PCB bring-up and hardware debugging support</li>
      <li>Python/Rust applications on embedded Linux (Yocto, Buildroot)</li>
    </ul>

    <!-- INDUSTRIES -->
    <h2>Industries we serve</h2>
    <div class="svc-feature-grid">
      <div class="svc-feature-card">
        <h3>Manufacturing</h3>
        <p>Machine uptime monitoring, OEE dashboards, predictive maintenance alerts, and production line telemetry for Industry 4.0 adoption.</p>
      </div>
      <div class="svc-feature-card">
        <h3>Agriculture</h3>
        <p>Soil moisture, temperature, and humidity sensing networks with automated irrigation triggers and crop advisory dashboards for farmers.</p>
      </div>
      <div class="svc-feature-card">
        <h3>Logistics &amp; Cold Chain</h3>
        <p>Real-time temperature and humidity monitoring for pharmaceutical, food, and chemical transport with automated breach alerts.</p>
      </div>
      <div class="svc-feature-card">
        <h3>Energy &amp; Utilities</h3>
        <p>Smart metering, load monitoring, DG performance tracking, and solar generation analytics for commercial and industrial facilities.</p>
      </div>
    </div>

    <!-- HOW WE WORK -->
    <h2>How we approach IoT projects</h2>
    <ul class="svc-includes">
      <li>Hardware selection guidance; we help you choose the right modules and connectivity for your deployment environment</li>
      <li>Architecture review; we validate protocol choices, cloud costs, and edge vs cloud compute split before you commit</li>
      <li>Firmware prototype: working device communicating with the cloud in the first sprint</li>
      <li>Cloud platform build: telemetry pipeline, device management, alerting, and APIs</li>
      <li>Dashboard &amp; mobile app: the interface your operators or end-customers will use daily</li>
      <li>Field deployment support; we help with provisioning, testing, and scaling to production</li>
      <li>Ongoing support: firmware bug fixes, cloud infrastructure scaling, feature additions</li>
    </ul>

    <!-- CTA -->
    <div class="svc-cta-strip">
      <p class="page-label">Ready to connect your hardware?</p>
      <h2>Let's engineer your IoT product together</h2>
      <p>Whether you have hardware already chosen or are starting from a concept, we can take your connected product from prototype to production-scale deployment.</p>
      <div class="hero-actions" style="justify-content:center; margin-top:24px">
        <a href="<?= BASE_PATH ?>/#contact" class="btn btn-primary" data-track="cta" data-cta-location="iot-final">Talk to Our Team</a>
        <a href="<?= BASE_PATH ?>/#ai-brief" class="btn btn-outline" data-track="cta" data-cta-location="iot-final">Scope Your Project</a>
      </div>
    </div>

  </div>
<?php include __DIR__ . '/../../includes/render-service-faqs.php'; ?>
</main>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
<?php require __DIR__ . '/../../includes/scripts.php'; ?>
</body>
</html>
