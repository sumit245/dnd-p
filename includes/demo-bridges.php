<?php
/**
 * Extra copy under the case study on some demo pages, keyed by portfolio slug.
 *
 * Gives brand-led portfolio pages a category-led search entrance without
 * changing their product names or sales copy. portfolios.bridge_html, edited
 * in admin, wins over an entry here.
 */
$bridges = [
    'hrmx' => [
        'heading' => 'What an HRMS should help a growing workforce manage',
        'body' => 'An HRMS brings employee records, attendance, leave, payroll and approvals into one workflow. It is most useful when branches, departments or field teams follow different rules and a generic subscription no longer matches the way the organisation operates.',
        'link' => '/services/industry-systems/',
        'link_text' => 'Explore custom industry management systems',
    ],
    'tms' => [
        'heading' => 'What a transport management system does',
        'body' => 'A transport management system connects bookings, operators, routes, vehicles, dispatch and trip status so teams can manage transport work from one place. Use the demo to identify the workflows and integrations a production system would need.',
        'link' => '/services/industry-systems/',
        'link_text' => 'Explore custom transport management software',
    ],
    'ghumantoo-app' => [
        'heading' => 'What a bus ticket booking app needs to handle',
        'body' => 'A bus booking app has to make route search, seat selection, payment and ticket verification clear on a small screen. This demo is a useful starting point for discussing the passenger, operator and trip workflows behind a production mobile application.',
        'link' => '/services/web-mobile-apps/',
        'link_text' => 'Explore custom web and mobile app development',
    ],
    'newgen-erp' => [
        'heading' => 'What manufacturing ERP software should connect',
        'body' => 'Manufacturing ERP software connects product definitions, material planning, purchasing, inventory, production, quality and dispatch. A useful evaluation starts with the hand-offs between teams rather than a list of isolated screens.',
        'link' => '/services/manufacturing-erp/',
        'link_text' => 'Explore custom manufacturing ERP development',
    ],
    'crm' => [
        'heading' => 'What custom CRM software should make easier',
        'body' => 'Custom CRM software should give sales and service teams one reliable view of leads, follow-ups, customer history and next actions. The right scope depends on the process around the CRM, including approvals, integrations and reporting.',
        'link' => '/services/erp-development/',
        'link_text' => 'Explore custom ERP and CRM development',
    ],
];

$html = [];
foreach ($bridges as $slug => $b) {
    $e = static fn(string $v): string => htmlspecialchars($v);
    $html[$slug] = "<h2>{$e($b['heading'])}</h2>\n<p>{$e($b['body'])}</p>\n"
        . "<p><a href=\"{{base}}{$b['link']}\">{$e($b['link_text'])} →</a></p>";
}
$html['hms'] = <<<'HTML'
<h2>Hospital management system online demo: what to evaluate</h2>
<p>Use a fictional patient journey to compare the demo with your hospital's daily work. Note what is available to your demo account and what needs a guided walkthrough.</p>
<ol>
  <li><strong>Registration and appointments:</strong> follow a sample booking and check how staff find the patient record.</li>
  <li><strong>Clinical handover:</strong> review how a visit connects to records, prescriptions and department tasks available in the demo.</li>
  <li><strong>Billing and reporting:</strong> trace a sample charge to a bill and identify the reports your administrators would need.</li>
  <li><strong>Implementation scope:</strong> list missing workflows, integrations, access rules and data migration requirements before requesting a proposal.</li>
</ol>
<h3>What should you check in an HMS dashboard?</h3>
<p>Check whether the dashboard answers your role's daily questions: which appointments need attention, which records are incomplete, and which bills need review. Follow a sample record back to its source and check the reporting period and access permissions. Ask for a walkthrough of any view your demo account cannot access.</p>
<p>For a system tailored to your organisation, review our <a href="{{base}}/services/hospital-management-system/">hospital management software development services</a>. Confirm the modules and delivery scope separately from what is shown in the demo.</p>
HTML;

return $html;
