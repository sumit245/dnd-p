<?php
/**
 * FAQ content for service pages that share the same accessible accordion.
 * Answers are intentionally scope-based and avoid unsupported guarantees.
 */
return [
    'erp-development' => [
        ['q' => 'What does custom ERP development include?', 'a' => 'Custom ERP development can connect finance, inventory, purchasing, sales, HR, approvals and reporting around your actual workflow. The final scope depends on the modules, integrations, migration and rollout stages agreed during discovery.'],
        ['q' => 'Can a custom ERP integrate with Tally or legacy systems?', 'a' => 'Yes. Integration is scoped around the data and workflows that need to move between systems. We assess the available exports or APIs, map the records, and validate the result before rollout.'],
        ['q' => 'How is a custom ERP project estimated?', 'a' => 'The estimate depends on the modules, number of roles and locations, data migration, integrations, hosting and testing required. A discovery step should define those variables before a fixed scope or delivery plan is agreed.'],
    ],
    'ecommerce' => [
        ['q' => 'What type of e-commerce platforms do you build?', 'a' => 'We build custom B2B and B2C stores, dealer portals, customer self-service platforms and multi-vendor marketplaces. The right architecture depends on catalogue, pricing, ordering, inventory, payment and ERP requirements.'],
        ['q' => 'Can an e-commerce portal connect to an ERP?', 'a' => 'Yes. A portal can be connected to an ERP or other business system for products, stock, pricing, customers, orders, invoices and fulfilment. The integration scope depends on the systems and data rules involved.'],
        ['q' => 'Should a business use a template store or custom development?', 'a' => 'A template store is often suitable for a straightforward catalogue and checkout. Custom development becomes more useful when pricing, approvals, inventory, dealer workflows or integrations do not fit the platform’s standard model.'],
    ],
    'data-analytics' => [
        ['q' => 'What data analytics solutions do you build?', 'a' => 'We build KPI dashboards, automated reporting, data pipelines, business intelligence views and analytics workflows that turn operational data into decision-ready information.'],
        ['q' => 'Can you connect dashboards to existing business systems?', 'a' => 'Yes. The first step is to identify the source systems, data definitions, refresh frequency, access roles and reporting questions. The dashboard should be validated against the source records before it becomes a management report.'],
        ['q' => 'How do you make sure a dashboard reports the right numbers?', 'a' => 'We define each metric, its source, calculation and reporting period, then test it against known records. This prevents a visually polished dashboard from hiding inconsistent definitions or incomplete data.'],
    ],
    'iot-embedded' => [
        ['q' => 'What is included in IoT product development?', 'a' => 'An IoT project can include embedded firmware, device connectivity, telemetry, cloud services, rules, alerts, dashboards and a companion mobile application. The exact scope follows the device and operational workflow.'],
        ['q' => 'Can you build both firmware and the device cloud platform?', 'a' => 'Yes. A connected product often needs coordinated work across firmware, communication protocols, cloud APIs, data storage, dashboards and operational support. These layers are scoped together so the device and platform can be tested as one system.'],
        ['q' => 'What information is needed to estimate an IoT project?', 'a' => 'Useful inputs include the device or sensor type, connectivity method, message frequency, power constraints, expected device count, user roles, alerts, dashboard needs and any existing hardware or cloud services.'],
    ],
    'industry-systems' => [
        ['q' => 'What industry management systems do you build?', 'a' => 'We build hospital management systems, hotel property management systems, transport management systems and finance or accounting workflows tailored to the organisation’s operating model.'],
        ['q' => 'Can an industry system be customised for different branches or roles?', 'a' => 'Yes. The scope can account for branch-level workflows, role-based access, approvals, reporting and integrations. Those rules should be documented during discovery so the system reflects how each location operates.'],
        ['q' => 'Can I see a working management-system demo first?', 'a' => 'Yes. The site includes working HMS and TMS demos. A demo is useful for reviewing workflows, but production scope, integrations, data migration and permissions should be assessed separately.'],
    ],
];
