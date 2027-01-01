<?php

namespace App\Modules\Organizations\Enums;

enum OrgCapability: string
{
    case Medicines = 'medicines';
    case Investigations = 'investigations';
    case Terms = 'terms';
    case Appointments = 'appointments';
    case PatientBills = 'patient_bills';
    case Lab = 'lab';
    case Pathology = 'pathology';
    case Sms = 'sms';
    case Letterhead = 'letterhead';
    case LandingPage = 'landing_page';
    case HospitalLink = 'hospital_link';
    case Chambers = 'chambers';
    case Seats = 'seats';
    case CatalogPriority = 'catalog_priority';
}
