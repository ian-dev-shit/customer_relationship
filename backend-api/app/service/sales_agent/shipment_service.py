from fastapi import HTTPException, status
from app.supabase_config.supabase import supabase_secondary

# Simula ng consignment number kung wala pang laman ang shipments table.
CONSIGNMENT_START = 100001


def _generate_consignment_note_number() -> str:
    """
    Kunin ang pinakamataas na numeric consignment_note_number sa shipments
    at i-increment para sa susunod na shipment (hal. 102254 -> 102255).
    """
    res = (
        supabase_secondary.table("shipments")
        .select("consignment_note_number")
        .execute()
    )

    numbers = []
    rows = res.data if isinstance(getattr(res, "data", None), list) else []
    for row in rows:
        value = str(row.get("consignment_note_number") or "").strip()
        if value.isdigit():
            numbers.append(int(value))

    return str(max(numbers) + 1) if numbers else str(CONSIGNMENT_START)


def _build_shipper_reference(inquiry: dict, inquiry_id: str) -> str:
    """
    Gumawa ng shipper reference mula sa inquiry code.
    Halimbawa: INQ-1002 -> INQ-1002-REF
    """
    code = str(inquiry.get("inquiry_code") or "").strip()
    if not code:
        code = f"INQ-{str(inquiry_id or '')[:8].upper()}"

    code = code.upper()
    return code if code.endswith("-REF") else f"{code}-REF"


async def create_shipment_record(payload_dict: dict, current_user: dict, client_ip: str):
    try:
        inquiry_id = str(payload_dict.get("inquiry_id") or "").strip()
        if not inquiry_id:
            raise HTTPException(
                status_code=status.HTTP_400_BAD_REQUEST,
                detail="inquiry_id is required."
            )

        # 1. I-check muna kung umiiral ang inquiry at kunin ang mga detalye nito.
        #    Gumamit ng limit(1) instead of maybe_single() dahil ang maybe_single()
        #    ay nagbabalik ng None kapag walang row, na nagdudulot ng
        #    "'NoneType' object has no attribute 'data'".
        inquiry_res = (
            supabase_secondary.table("inquiries")
            .select("*")
            .eq("id", inquiry_id)
            .limit(1)
            .execute()
        )
        inquiry = inquiry_res.data[0] if inquiry_res and inquiry_res.data else None
        if not inquiry:
            raise HTTPException(
                status_code=status.HTTP_404_NOT_FOUND,
                detail=f"Inquiry with ID {inquiry_id} not found."
            )

        # 2. Idempotency: kung may existing shipment na para sa inquiry,
        #    i-reuse ito para hindi makagawa ng duplicate kapag nag-retry.
        existing_shipment_res = (
            supabase_secondary.table("shipments")
            .select("*")
            .eq("inquiry_id", inquiry_id)
            .limit(1)
            .execute()
        )
        existing_shipment = (
            existing_shipment_res.data[0]
            if existing_shipment_res and existing_shipment_res.data
            else None
        )

        if existing_shipment:
            shipment = existing_shipment
        else:
            # 2b. Auto-generate ang consignment note number at shipper reference
            #     kung blangko ang ipinasa ng frontend.
            payload_dict["consignment_note_number"] = (
                str(payload_dict.get("consignment_note_number") or "").strip()
                or _generate_consignment_note_number()
            )
            payload_dict["shipper_reference"] = (
                str(payload_dict.get("shipper_reference") or "").strip()
                or _build_shipper_reference(inquiry, inquiry_id)
            )

            # 2c. I-insert ang bagong shipment record
            shipment_res = supabase_secondary.table("shipments").insert(payload_dict).execute()
            if not shipment_res or not shipment_res.data:
                raise HTTPException(
                    status_code=status.HTTP_400_BAD_REQUEST,
                    detail="Failed to insert shipment record into database."
                )
            shipment = shipment_res.data[0]

        # 3. Automatic na i-update ang status ng inquiry sa 'closed_won'
        supabase_secondary.table("inquiries").update({"status": "closed_won"}).eq("id", inquiry_id).execute()

        # =========================================================================
        # 4. AUTOMATIC TICKET CREATION PARA SA SUPER ADMIN
        # =========================================================================
        existing_ticket_res = (
            supabase_secondary.table("customer_tickets")
            .select("id")
            .eq("inquiry_id", inquiry_id)
            .limit(1)
            .execute()
        )
        existing_ticket = (
            existing_ticket_res.data[0]
            if existing_ticket_res and existing_ticket_res.data
            else None
        )

        if not existing_ticket:
            ticket_payload = {
                "inquiry_id": inquiry_id,
                "company_name": inquiry.get("company_name"),
                "contact_person": inquiry.get("contact_person"),
                "email": inquiry.get("email"),
                "phone_number": inquiry.get("phone_number"),
                "pickup_datetime": inquiry.get("pickup_datetime"),  # Para sa countdown
                "ticket_status": "for_account"  # Default status para sa super admin dashboard
            }
            supabase_secondary.table("customer_tickets").insert(ticket_payload).execute()

        return shipment

    except HTTPException as he:
        raise he
    except Exception as e:
        raise HTTPException(
            status_code=status.HTTP_500_INTERNAL_SERVER_ERROR,
            detail=f"Database error during shipment creation: {str(e)}"
        )