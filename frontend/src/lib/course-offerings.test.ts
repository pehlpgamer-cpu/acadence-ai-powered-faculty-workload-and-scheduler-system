import { describe, expect, it } from 'vitest'
import { parseCourseOfferingForm } from './course-offerings'

const courseId = '01950000-0000-7000-8000-000000000001'
const sectionId = '01950000-0000-7000-8000-000000000002'

function offeringForm(reason: string) {
  const form = new FormData()
  form.set('course_id', courseId)
  form.set('college_section_id', sectionId)
  form.set('exception_reason', reason)
  return form
}

describe('parseCourseOfferingForm', () => {
  it('normalizes empty optional fields before sending a curriculum offering', () => {
    expect(parseCourseOfferingForm(offeringForm('  '))).toMatchObject({
      success: true,
      data: { course_id: courseId, college_section_id: sectionId, exception_reason: null, required_room_type_id: null },
    })
  })

  it('trims the off-cycle reason and rejects reasons beyond the API limit', () => {
    expect(parseCourseOfferingForm(offeringForm('  Catch-up class  '))).toMatchObject({
      success: true,
      data: { exception_reason: 'Catch-up class' },
    })
    expect(parseCourseOfferingForm(offeringForm('a'.repeat(501)))).toMatchObject({ success: false })
  })
})
