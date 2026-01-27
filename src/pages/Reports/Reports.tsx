import { useState } from 'react'
import ReportModal from '../../components/ReportModal/ReportModal'
import { reportsConfig, ReportConfig } from '../Home/reportsConfig'
import './Reports.css'

export default function Reports() {
  const [selectedReport, setSelectedReport] = useState<ReportConfig | null>(null)

  return (
    <div className="reports-page">
      <div className="reports-grid">
        {reportsConfig.map((report) => (
          <button
            key={report.id}
            className="report-tile"
            onClick={() => setSelectedReport(report)}
          >
            <span>{report.name}</span>
            <span className="tile-icon">+</span>
          </button>
        ))}
      </div>

      {selectedReport && (
        <ReportModal
          isOpen={!!selectedReport}
          onClose={() => setSelectedReport(null)}
          title="Параметры отчета"
          reportName={selectedReport.name}
          actionUrl={selectedReport.actionUrl}
          fields={selectedReport.fields}
        />
      )}
    </div>
  )
}

