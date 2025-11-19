import { Row, Label, Textarea } from './ui/ui.jsx';
import { useI18n } from '../i18n.jsx';

export default function Step3({ formData, setFormData }) {
  const { t } = useI18n();

  return (
    <>
      <Row>
        <Label>{t('contact.adicional', 'Additional Information')}</Label>
        <Textarea
          value={formData.notas}
          onChange={(e) => setFormData(f => ({ ...f, notas: e.target.value }))}
          placeholder={t('contact.adicional_placeholder', 'Group Reference')}
        />
      </Row>

      <div
        style={{
          background:'#f9fafb', border:'1px solid #e5e7eb', borderRadius:10,
          padding:12, fontSize:13, color:'#374151', marginTop:4
        }}
      >
        <strong>{t('priceSummary', 'Price summary')}</strong><br />
        First name: {formData.nombre || '—'}<br />
        Email: {formData.email || '—'}<br />
        Date: {formData.fecha || '—'}<br />
        No. of travelers: {formData.personas || '—'}<br />
        {t('contact.adicional', 'Additional Information')}: {formData.notas ? formData.notas.slice(0, 120) : '—'}
      </div>

      {/* Sin botón: SidebarSummary maneja "Confirm Booking" */}
    </>
  );
}
