"""Regression test for the scheduled full-suite workflow wiring."""

import unittest
from pathlib import Path


ROOT = Path(__file__).resolve().parents[2]


class CiWorkflowTest(unittest.TestCase):
    def test_daily_workflow_reuses_ci_and_coverage_subscribes_to_both(self):
        ci = (ROOT / ".github/workflows/ci.yml").read_text()
        daily = (ROOT / ".github/workflows/daily-full-test.yml").read_text()
        coverage = (ROOT / ".github/workflows/coverage-badge.yml").read_text()

        self.assertTrue(ci.startswith("name: CI\n"))
        self.assertIn("  workflow_dispatch:\n  workflow_call:", ci)
        self.assertNotIn("  schedule:", ci)
        self.assertIn("  push:\n    branches:\n      - master", ci)
        self.assertIn("  pull_request:\n    branches:\n      - master", ci)
        self.assertIn("cancel-in-progress: true", ci)

        self.assertTrue(daily.startswith("name: Daily full test\n"))
        self.assertIn("  schedule:\n    # Daily at 03:34 Asia/Shanghai (19:34 UTC on the previous day).\n"
                      "    - cron: '34 19 * * *'", daily)
        self.assertNotIn("workflow_dispatch:", daily)
        self.assertNotIn("push:", daily)
        self.assertNotIn("pull_request:", daily)
        self.assertNotIn("concurrency:", daily)
        self.assertIn("permissions:\n  contents: read", daily)
        self.assertIn("uses: ./.github/workflows/ci.yml", daily)
        self.assertIn("workflows: [CI, Daily full test]", coverage)


if __name__ == "__main__":
    unittest.main()
