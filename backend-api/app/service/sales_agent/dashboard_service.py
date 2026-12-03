import pandas as pd
import numpy as np
from cachetools import TTLCache
from datetime import datetime, timezone
from sklearn.linear_model import LogisticRegression
from app.supabase_config.supabase import supabase_secondary

# Max 100 cached entries, expires after 120 seconds (2 mins)
kpi_cache = TTLCache(maxsize=100, ttl=120)

def clear_kpi_cache():
    """I-clear ang naka-cache na KPIs kapag may nagbago sa inquiries."""
    kpi_cache.clear()


class SalesDashboardService:
    def __init__(self):
        self.supabase = supabase_secondary

    async def get_sales_kpis(self, agent_id: str = None, force_refresh: bool = False):
        """
        Kumukuha ng inquiries data na naka-cache gamit ang cachetools TTLCache.
        """
        cache_key = f"sales_kpis:{agent_id or 'ALL'}"

        if not force_refresh and cache_key in kpi_cache:
            return kpi_cache[cache_key]

        try:
            query = self.supabase.table("inquiries").select("*")
            if agent_id:
                query = query.eq("assigned_agent_id", agent_id)

            response = query.execute()
            raw_data = response.data if response.data else []

            if not raw_data:
                empty_result = {
                    "total_leads_current_month": 0,
                    "total_leads_last_month": 0,
                    "lead_growth_percentage": 0.0,
                    "active_leads": 0,
                    "qualifying_opportunities": 0,
                    "total_closed_won": 0,
                    "total_closed_lost": 0,
                    "predicted_conversion_health_score": 0.0,
                    "cached": False
                }
                kpi_cache[cache_key] = empty_result
                return empty_result

            df = pd.DataFrame(raw_data)

            if "created_at" in df.columns:
                df["created_at"] = pd.to_datetime(df["created_at"], errors="coerce")
            else:
                df["created_at"] = datetime.now(timezone.utc)

            now = datetime.now(timezone.utc)
            current_year, current_month = now.year, now.month

            first_day_current_month = pd.Timestamp(year=current_year, month=current_month, day=1, tz="UTC")

            if current_month == 1:
                first_day_last_month = pd.Timestamp(year=current_year - 1, month=12, day=1, tz="UTC")
            else:
                first_day_last_month = pd.Timestamp(year=current_year, month=current_month - 1, day=1, tz="UTC")

            current_month_mask = df["created_at"] >= first_day_current_month
            total_leads_current = int(np.sum(current_month_mask))

            last_month_mask = (df["created_at"] >= first_day_last_month) & (df["created_at"] < first_day_current_month)
            total_leads_last = int(np.sum(last_month_mask))

            if total_leads_last > 0:
                lead_growth = float(((total_leads_current - total_leads_last) / total_leads_last) * 100)
            else:
                lead_growth = 100.0 if total_leads_current > 0 else 0.0

            active_mask = ~df["status"].isin(["closed_won", "closed_lost"])
            active_leads_count = int(np.sum(active_mask))

            qualifying_mask = df["status"] == "qualifying"
            qualifying_count = int(np.sum(qualifying_mask))

            closed_won_count = int(np.sum(df["status"] == "closed_won"))
            closed_lost_count = int(np.sum(df["status"] == "closed_lost"))

            conversion_score = 50.0
            if len(df) >= 5:
                try:
                    df["has_contact"] = df["email"].notnull() & df["phone_number"].notnull()
                    df["amount_filled"] = df["estimated_amount"].fillna(0) > 0
                    df["is_won"] = (df["status"] == "closed_won").astype(int)

                    X = df[["has_contact", "amount_filled"]].astype(int)
                    y = df["is_won"]

                    if y.nunique() > 1:
                        model = LogisticRegression()
                        model.fit(X, y)
                        probabilities = model.predict_proba(X)[:, 1]
                        conversion_score = float(np.mean(probabilities) * 100)
                except Exception as ml_err:
                    print(f"ML Scoring fallback triggered: {ml_err}")
                    conversion_score = float((closed_won_count / (closed_won_count + closed_lost_count + 1)) * 100)

            result = {
                "total_leads_current_month": total_leads_current,
                "total_leads_last_month": total_leads_last,
                "lead_growth_percentage": round(lead_growth, 2),
                "active_leads": active_leads_count,
                "qualifying_opportunities": qualifying_count,
                "total_closed_won": closed_won_count,
                "total_closed_lost": closed_lost_count,
                "predicted_conversion_health_score": round(conversion_score, 2)
            }

            kpi_cache[cache_key] = result
            return result

        except Exception as e:
            raise Exception(f"Dashboard Service Error: {str(e)}")