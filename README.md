# Clinic Platform

A WordPress foundation for a multidisciplinary, hybrid clinic. The current release includes an administrative dashboard, a public-facing service catalog, and a private professional directory.

## Requirements

- WordPress 6.2 or newer
- PHP 7.4 or newer

## Current scope

- Bilingual-ready admin dashboard (Persian/English presentation toggle).
- Service catalog managed as a dedicated WordPress content type.
- Private professional directory with profile photo, internal biography and summary, professional role, verified qualifications, working languages, specialty assignments, delivery modes, and active/inactive status.
- Professional directory includes searchable records, status/specialty/delivery-mode filters, sortable role/status columns, and a responsive editor layout.
- Professional admin labels and field guidance follow the WordPress admin locale (Persian RTL or English LTR).
- Professional profiles are restricted to users with the WordPress `manage_options` capability and are excluded from public queries and the REST API.
- Professional specialty and delivery-mode assignments reuse the service catalog's controlled taxonomies.
- Independent hierarchical classification by **Specialty**, **Condition & Population**, and **Intervention**.
- Separate **Delivery Modes** classification (for example: Online, In person, or Hybrid).
- Public service listing shortcode: `[clinic_services]` (optional `limit` attribute, maximum 48).
- Existing `[clinic_platform]` placeholder shortcode.
- Private client administration register for minimal contact and workflow details; it is not a clinical record system.
- No diagnoses, symptoms, assessments, treatment notes, medication, or other clinical data are collected by the client register.

## Classification model

These concepts are deliberately separate:

1. **Specialty** — the professional discipline that provides a service (for example, Psychology & Psychotherapy, Cognitive Rehabilitation, or Occupational Therapy).
2. **Condition & Population** — the conditions, needs, or population groups a service is relevant to (for example, ADHD, autism, or learning difficulties).
3. **Intervention** — the method or approach used (for example, EEG, tES, TMS, or neurofeedback).
4. **Delivery Mode** — how the service is delivered (Online, In person, or Hybrid).

A service may be assigned multiple terms in each taxonomy. All three classification taxonomies are hierarchical, so sub-specialties and nested groupings can be added later. The plugin does not pre-populate terms: the clinic should confirm its exact specialty list before entering official terms.

## Managing services

In WordPress Admin, open **Clinic Platform → Services**.

For each service:
1. Add a title and public description.
2. Add a concise excerpt for the service card.
3. Assign one or more Specialties.
4. Optionally assign relevant Conditions & Populations and Interventions.
5. Assign one or more Delivery Modes.
6. Optionally add a featured image.
7. Publish only after the public wording has been reviewed.

Classification terms are managed from the service editor or their taxonomy screens. No categories, prices, or clinical records are pre-populated.

## Managing professionals

In WordPress Admin, open **Clinic Platform → Professionals**.

For each professional:
1. Use the post title for the professional's name.
2. Add a profile photo using the Featured Image panel.
3. Use the main editor for an internal professional biography and the excerpt for a concise internal summary.
4. Add a professional role/title, verified qualifications, and working languages in **Professional Profile**.
5. Assign one or more Specialties and Delivery Modes using the shared classification panels.
6. Set the operational status to Active or Inactive. Inactive profiles remain available for historical reference but should not be assigned to new work.

In the directory, search by name or profile text, filter by status, specialty, or delivery mode, and sort the role or status columns when needed.

Professional profiles are private operational records. They are not published as public profile pages and are not exposed through the WordPress REST API. The directory and editor are designed for internal team administration; the bilingual interface follows the WordPress administrator language, not the separate dashboard presentation toggle. Do not enter identity numbers, license numbers, patient details, clinical notes, or other sensitive information in this prototype. The module does not manage schedules, availability, contracts, payments, or appointment assignment.


## Managing client administration

In WordPress Admin, open **Clinic Platform → Clients**.

The register is limited to basic operational coordination:
1. Client name (used as the WordPress record title).
2. Automatically assigned internal reference code.
3. Email and/or phone contact details.
4. Country or region.
5. Preferred language and contact channel.
6. Relationship status: New inquiry, Active, Inactive, or Archived.
7. Optional referral source.
8. A simple operational flag indicating whether permission to contact through the selected channel has been confirmed.

The list can be searched by record title, filtered by relationship status, and sorted by internal code, language, or status. Access is restricted to WordPress users with `manage_options`; records are not public and are not exposed through the WordPress REST API.

**Important privacy boundary:** this implementation is an administrative prototype, not a production-ready patient database. Do not enter real client information until the hosting environment, encryption at rest, access roles, audit trails, backups, retention/deletion procedures, privacy notices, cross-border data handling, and applicable legal requirements have been independently reviewed. The contact-permission checkbox is only an operational reminder; it is not a legally sufficient consent-management system. Never store diagnoses, symptoms, assessment results, treatment notes, medication, identity numbers, or clinical documents in this module.

## Displaying the public catalog

Create or edit a WordPress page and add:

```text
[clinic_services]
```

To limit the number of cards:

```text
[clinic_services limit="6"]
```

Only published service descriptions are displayed. The shortcode does not display draft or private services. Public cards display all assigned classification metadata: specialties, relevant conditions or populations, interventions, and delivery modes. Each group is omitted when no terms are assigned.

## Important boundaries

This is an early platform foundation, not a production-ready clinical record system. Do not enter real patient information, clinical notes, assessment results, or treatment details. The client administration register must also remain test-only until the privacy and security controls listed above are reviewed. Authentication roles, consent, privacy, retention, audit logging, backups, and applicable legal requirements must be designed and reviewed before patient-facing accounts or clinical records are introduced.

Multilingual service content should be implemented with a deliberate translation workflow (for example, a compatible multilingual WordPress plugin) before publishing both language versions. The current dashboard language toggle changes only the dashboard interface.
