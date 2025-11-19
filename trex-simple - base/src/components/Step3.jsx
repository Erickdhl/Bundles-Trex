import { Row, Label, Textarea, Actions, Button } from './ui.jsx';

export default function Step3({ formData, setFormData, onFinish }) {
  return (
    <>
      <Row>
        <Label>Notas</Label>
        <Textarea
          value={formData.notas}
          onChange={(e) => setFormData(f => ({ ...f, notas: e.target.value }))}
          placeholder="Observaciones opcionales…"
        />
      </Row>

      <div
        style={{
          background: '#f9fafb', border: '1px solid #e5e7eb', borderRadius: 10,
          padding: 12, fontSize: 13, color: '#374151', marginTop: 4
        }}
      >
        <strong>Resumen</strong><br />
        Nombre: {formData.nombre || '—'}<br />
        Email: {formData.email || '—'}<br />
        Fecha: {formData.fecha || '—'}<br />
        Personas: {formData.personas || '—'}<br />
        Notas: {formData.notas ? formData.notas.slice(0, 120) : '—'}
      </div>

      <Actions>
        <Button onClick={onFinish}>Finalizar</Button>
      </Actions>
    </>
  );
}
