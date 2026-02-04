"""
advisor.py

Simple rule-based AI budgeting advisor.

This module expects JSON on stdin describing the user's financial
history and current budget, and prints a JSON response to stdout
containing insights and recommendations.

This is intentionally simple and explainable for academic purposes.
"""

import json
import sys
from typing import Any, Dict, List


def analyze(data: Dict[str, Any]) -> Dict[str, Any]:
    """
    Main analysis function.

    Expected input format (example, can be adapted to match PHP):
    {
        "summary": {
            "total_income": 50000,
            "total_expenses": 42000,
            "wallet_balance": 8000
        },
        "categories": [
            {"name": "Food", "amount": 15000},
            {"name": "Transport", "amount": 5000},
            ...
        ]
    }
    """
    summary = data.get("summary", {}) or {}
    categories = data.get("categories", []) or []

    total_income = float(summary.get("total_income", 0.0))
    total_expenses = float(summary.get("total_expenses", 0.0))
    wallet_balance = float(summary.get("wallet_balance", 0.0))

    insights: List[str] = []
    advice: List[str] = []
    confidence = 0.7  # simple constant for now

    # Basic savings outcome
    savings = total_income - total_expenses
    if total_income > 0:
        savings_rate = savings / total_income
    else:
        savings_rate = 0.0

    if savings > 0:
        insights.append(
            f"You are saving approximately KES {savings:.0f} this period."
        )
        if savings_rate < 0.1:
            advice.append(
                "You are saving less than 10% of your income. "
                "Try to target at least 15% savings by reducing non-essential spending."
            )
        else:
            advice.append(
                "You are saving a healthy portion of your income. "
                "Consider setting a clear savings goal (e.g., emergency fund or business investment)."
            )
    elif savings == 0:
        insights.append("Your income and expenses are balanced.")
        advice.append(
            "Even a small monthly saving (for example KES 500–1000) can help you build an emergency cushion."
        )
    else:
        overspend = abs(savings)
        insights.append(
            f"You are overspending by about KES {overspend:.0f} this period."
        )
        advice.append(
            "You are spending more than you earn. Start by identifying 1–2 categories where you can cut costs this week."
        )

    # Category-level checks: flag categories taking large share of income
    for cat in categories:
        name = str(cat.get("name", "Unknown"))
        amount = float(cat.get("amount", 0.0))
        if total_income > 0:
            share = amount / total_income
        else:
            share = 0.0

        if share > 0.4:
            insights.append(
                f"Your spending on {name} is taking more than 40% of your income."
            )
            advice.append(
                f"Consider setting a clear weekly limit for {name} and tracking it closely."
            )
        elif share > 0.25 and name.lower() not in ["rent", "loan repayment"]:
            advice.append(
                f"Your {name} spending is fairly high. Ask yourself if every expense in this category is essential."
            )

    # Simple rule based on wallet balance
    if wallet_balance < 1000 and total_income > 0:
        advice.append(
            "Your wallet balance is quite low. Try to keep at least a small buffer for emergencies."
        )

    if not insights:
        insights.append(
            "I have reviewed your data but there is limited information so far. Please record more income and expenses."
        )

    if not advice:
        advice.append(
            "Maintain consistent tracking of all income and expenses. This will help you see clear patterns over time."
        )

    return {
        "insights": insights,
        "advice": advice,
        "confidence": confidence,
    }


def main() -> None:
    raw = sys.stdin.read()
    try:
        data = json.loads(raw) if raw.strip() else {}
    except json.JSONDecodeError:
        result = {
            "insights": [],
            "advice": [
                "I could not read your financial data. Please try again.",
            ],
            "confidence": 0.0,
        }
    else:
        result = analyze(data)

    print(json.dumps(result))


if __name__ == "__main__":
    main()

